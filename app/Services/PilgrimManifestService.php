<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPilgrim;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PilgrimManifestService
{
    public const MIN_PASSPORT_MONTHS = 6;

    public const GENDERS = ['male', 'female'];

    public const RELATIONSHIPS = ['self', 'spouse', 'child', 'parent', 'sibling', 'other'];

    public function __construct(
        private AuditLogService $audit,
    ) {
    }

    public function summary(Booking $booking): array
    {
        $booking->loadMissing(['departure', 'pilgrims.documents']);

        $departureDate = $booking->departure?->departure_date;
        $paxCount = max(0, (int) $booking->pax_count);
        $pilgrims = $booking->pilgrims->sortBy('id')->values();

        $completeCount = 0;
        $passportPendingCount = 0;
        $passportExpiringCount = 0;
        $incompleteCount = 0;
        $items = [];

        foreach ($pilgrims as $index => $pilgrim) {
            $hasNik = $this->hasEncryptedValue($pilgrim, 'nik');
            $hasPassport = $this->hasEncryptedValue($pilgrim, 'passport_number');
            $passportIssue = $this->passportIssue($pilgrim, $departureDate);
            $status = $this->resolveStatus($pilgrim, $hasPassport, $passportIssue);

            match ($status) {
                'complete' => $completeCount++,
                'passport_pending' => $passportPendingCount++,
                'passport_expiring' => $passportExpiringCount++,
                default => $incompleteCount++,
            };

            $items[] = [
                'slot' => $index + 1,
                'pilgrim' => $pilgrim,
                'status' => $status,
                'has_nik' => $hasNik,
                'has_passport' => $hasPassport,
                'nik_masked' => $this->maskEncrypted($pilgrim, 'nik'),
                'passport_masked' => $this->maskEncrypted($pilgrim, 'passport_number'),
                'passport_issue' => $passportIssue,
            ];
        }

        $savedCount = $pilgrims->count();
        $emptySlots = max(0, $paxCount - $savedCount);
        $progressPercent = $paxCount > 0
            ? min(100, (int) round(($completeCount / $paxCount) * 100))
            : 0;

        return [
            'pax_count' => $paxCount,
            'saved_count' => $savedCount,
            'complete_count' => $completeCount,
            'passport_pending_count' => $passportPendingCount,
            'passport_expiring_count' => $passportExpiringCount,
            'incomplete_count' => $incompleteCount,
            'empty_slots' => $emptySlots,
            'progress_percent' => $progressPercent,
            'is_all_complete' => $paxCount > 0 && $completeCount >= $paxCount,
            'departure_date' => $departureDate,
            'items' => $items,
        ];
    }

    public function savePilgrim(
        Booking $booking,
        ?int $pilgrimId,
        array $input,
        ?User $actor = null
    ): BookingPilgrim {
        return DB::transaction(function () use ($booking, $pilgrimId, $input, $actor) {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            $isUpdate = $pilgrimId !== null;
            $oldSnapshot = null;

            if ($isUpdate) {
                $pilgrim = BookingPilgrim::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->lockForUpdate()
                    ->findOrFail($pilgrimId);

                $oldSnapshot = $this->auditSnapshot($pilgrim);
                $oldSnapshot['booking_code'] = $lockedBooking->booking_code;
            } else {
                $currentCount = BookingPilgrim::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->count();

                if ($currentCount >= (int) $lockedBooking->pax_count) {
                    throw new RuntimeException('slot_full');
                }

                $pilgrim = new BookingPilgrim(['booking_id' => $lockedBooking->id]);
            }

            $pilgrim->full_name = $this->normalizeName((string) ($input['full_name'] ?? ''));
            $pilgrim->gender = $input['gender'] ?: null;
            $pilgrim->birth_date = $input['birth_date'] ?: null;
            $pilgrim->nationality = trim((string) ($input['nationality'] ?? '')) ?: 'Indonesia';
            $pilgrim->phone = trim((string) ($input['phone'] ?? '')) ?: null;
            $pilgrim->relationship = $input['relationship'] ?: null;
            $pilgrim->passport_expiry_date = $input['passport_expiry_date'] ?: null;

            // Kosong saat edit berarti data lama terenkripsi tetap dipertahankan
            $nik = $this->normalizeDigits($input['nik'] ?? null);
            $nikUpdated = $nik !== null;
            if ($nikUpdated) {
                $pilgrim->nik = $nik;
            }

            $passportNumber = $this->normalizePassport($input['passport_number'] ?? null);
            $passportUpdated = $passportNumber !== null;
            if ($passportUpdated) {
                $pilgrim->passport_number = $passportNumber;
            }

            $pilgrim->save();
            $pilgrim->refresh();

            $newSnapshot = $this->auditSnapshot($pilgrim);
            $newSnapshot['booking_code'] = $lockedBooking->booking_code;

            if ($isUpdate) {
                $newSnapshot['nik_updated'] = $nikUpdated;
                $newSnapshot['passport_updated'] = $passportUpdated;
            }

            $actor?->loadMissing('role');
            $this->audit->log(
                $isUpdate ? 'booking_pilgrim.updated' : 'booking_pilgrim.created',
                $pilgrim,
                $oldSnapshot,
                $newSnapshot,
                $actor
            );

            return $pilgrim;
        });
    }

    public function deletePilgrim(Booking $booking, int $pilgrimId, ?User $actor = null): BookingPilgrim
    {
        return DB::transaction(function () use ($booking, $pilgrimId, $actor) {
            $lockedBooking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($booking->id);

            $pilgrim = BookingPilgrim::query()
                ->where('booking_id', $lockedBooking->id)
                ->lockForUpdate()
                ->findOrFail($pilgrimId);

            $oldSnapshot = $this->auditSnapshot($pilgrim);
            $oldSnapshot['booking_code'] = $lockedBooking->booking_code;
            $oldSnapshot['detached_documents_count'] = $pilgrim->documents()->count();

            // FK di booking_documents memakai nullOnDelete, jadi file lama tetap aman
            $pilgrim->delete();

            $actor?->loadMissing('role');
            $this->audit->log(
                'booking_pilgrim.deleted',
                $pilgrim,
                $oldSnapshot,
                [
                    'booking_id' => (int) $lockedBooking->id,
                    'booking_code' => $lockedBooking->booking_code,
                ],
                $actor
            );

            return $pilgrim;
        });
    }

    public function hasEncryptedValue(BookingPilgrim $pilgrim, string $attribute): bool
    {
        $raw = $pilgrim->getRawOriginal($attribute);

        return is_string($raw) && trim($raw) !== '';
    }

    public function maskEncrypted(BookingPilgrim $pilgrim, string $attribute): ?string
    {
        if (!$this->hasEncryptedValue($pilgrim, $attribute)) {
            return null;
        }

        try {
            $value = trim((string) ($pilgrim->getAttribute($attribute) ?? ''));
        } catch (DecryptException) {
            return '••••';
        }

        if ($value === '') {
            return null;
        }

        $len = mb_strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', min($len - 4, 8)) . mb_substr($value, -4);
    }

    public function normalizeName(string $value): string
    {
        return Str::upper((string) preg_replace('/\s+/', ' ', trim($value)));
    }

    public function normalizeDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = (string) preg_replace('/[\s.\-]+/', '', trim($value));

        return $clean !== '' ? $clean : null;
    }

    public function normalizePassport(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = Str::upper((string) preg_replace('/[\s\-]+/', '', trim($value)));

        return $clean !== '' ? $clean : null;
    }

    private function auditSnapshot(BookingPilgrim $pilgrim): array
    {
        return [
            'booking_id' => (int) $pilgrim->booking_id,
            'full_name' => (string) $pilgrim->full_name,
            'gender' => $pilgrim->gender,
            'birth_date' => $pilgrim->birth_date?->format('Y-m-d'),
            'nationality' => $pilgrim->nationality,
            'phone' => $pilgrim->phone,
            'relationship' => $pilgrim->relationship,
            'passport_expiry_date' => $pilgrim->passport_expiry_date?->format('Y-m-d'),
            'has_nik' => $this->hasEncryptedValue($pilgrim, 'nik'),
            'nik_masked' => $this->maskEncrypted($pilgrim, 'nik'),
            'has_passport' => $this->hasEncryptedValue($pilgrim, 'passport_number'),
            'passport_masked' => $this->maskEncrypted($pilgrim, 'passport_number'),
        ];
    }

    private function passportIssue(BookingPilgrim $pilgrim, ?CarbonInterface $departureDate): ?string
    {
        if ($pilgrim->passport_expiry_date === null) {
            return null;
        }

        $reference = ($departureDate ? $departureDate->copy() : Carbon::now())->startOfDay();
        $minValid = $reference->copy()->addMonthsNoOverflow(self::MIN_PASSPORT_MONTHS);
        $expiry = $pilgrim->passport_expiry_date->copy()->startOfDay();

        if ($expiry->lt($reference)) {
            return 'expired';
        }

        if ($expiry->lt($minValid)) {
            return 'expiring_soon';
        }

        return null;
    }

    private function resolveStatus(BookingPilgrim $pilgrim, bool $hasPassport, ?string $passportIssue): string
    {
        $hasCore = filled($pilgrim->full_name)
            && filled($pilgrim->gender)
            && $pilgrim->birth_date !== null
            && filled($pilgrim->relationship);

        if (!$hasCore) {
            return 'incomplete';
        }

        if (!$hasPassport || $pilgrim->passport_expiry_date === null) {
            return 'passport_pending';
        }

        if ($passportIssue !== null) {
            return 'passport_expiring';
        }

        return 'complete';
    }

    public function labels(string $locale): array
    {
        $dict = [
            'id' => [
                'eyebrow' => 'Data Jamaah Berangkat',
                'title' => 'Daftar Peserta & Paspor',
                'subtitle' => 'Data dapat diisi bertahap satu per satu. Jika paspor belum terbit, boleh dikosongkan dulu dan dilengkapi menyusul.',
                'admin_hint' => 'Mode Staf: Anda dapat langsung menginput atau memperbaiki data apabila jamaah mengirimkan foto KTP/paspor lewat WhatsApp.',
                'progress_label' => ':complete dari :total data jamaah lengkap',
                'add_btn' => 'Tambah Data Jamaah',
                'fill_btn' => 'Isi Data Jamaah',
                'edit_btn' => 'Edit Data',
                'delete_btn' => 'Hapus',
                'confirm_delete_title' => 'Hapus data jamaah ini?',
                'confirm_delete_note' => 'File dokumen yang sudah terunggah tetap tersimpan aman dan tidak ikut terhapus.',
                'confirm_delete_yes' => 'Ya, Hapus',
                'cancel_btn' => 'Batal',
                'save_btn' => 'Simpan Data Jamaah',
                'saving_btn' => 'Menyimpan...',
                'close_btn' => 'Tutup',
                'slot_label' => 'Jamaah :number',
                'empty_title' => 'Data belum diisi',
                'empty_desc' => 'Klik tombol di bawah untuk melengkapi identitas peserta ini.',
                'status_complete' => 'Lengkap',
                'status_passport_pending' => 'Paspor menyusul',
                'status_passport_expiring' => 'Perlu dicek',
                'status_incomplete' => 'Belum lengkap',
                'form_add_title' => 'Tambah Data Jamaah',
                'form_edit_title' => 'Edit Data Jamaah',
                'label_name' => 'Nama Lengkap (Sesuai Paspor / KTP)',
                'help_name' => 'Tulis tanpa gelar sesuai identitas resmi. Sistem otomatis mengubah ke huruf kapital.',
                'placeholder_name' => 'Contoh: BUDI SANTOSO',
                'label_gender' => 'Jenis Kelamin',
                'gender_placeholder' => 'Pilih jenis kelamin',
                'gender_male' => 'Laki-laki',
                'gender_female' => 'Perempuan',
                'label_birth_date' => 'Tanggal Lahir',
                'label_relationship' => 'Hubungan dengan Pemesan',
                'relationship_placeholder' => 'Pilih hubungan',
                'label_nationality' => 'Kewarganegaraan',
                'label_phone' => 'No. HP / WhatsApp (Opsional)',
                'help_phone' => 'Boleh dikosongkan untuk anak-anak atau jika nomor sama dengan pemesan.',
                'label_nik' => 'NIK / Nomor KTP (Opsional)',
                'help_nik_new' => '16 digit angka. Disimpan terenkripsi dan tidak ditampilkan utuh setelah tersimpan.',
                'help_nik_saved' => 'NIK sudah tersimpan aman. Kosongkan kolom ini jika tidak ingin mengubahnya.',
                'label_passport' => 'Nomor Paspor (Opsional / Boleh Menyusul)',
                'help_passport_new' => 'Boleh dikosongkan jika paspor sedang dibuat atau diperpanjang.',
                'help_passport_saved' => 'Nomor paspor sudah tersimpan aman. Kosongkan jika tidak ingin mengubahnya.',
                'label_passport_expiry' => 'Masa Berlaku Paspor',
                'help_passport_expiry' => 'Idealnya masih berlaku minimal 6 bulan sejak tanggal keberangkatan.',
                'passport_expired_warn' => 'Paspor sudah melewati tanggal keberangkatan. Segera jadwalkan perpanjangan.',
                'passport_expiring_warn' => 'Masa berlaku paspor kurang dari 6 bulan dari tanggal keberangkatan. Mohon koordinasikan perpanjangan.',
                'passport_pending_note' => 'Data paspor belum lengkap. Boleh menyusul sebelum proses pengajuan visa.',
                'field_birth' => 'Tgl. Lahir',
                'field_nik' => 'NIK',
                'field_passport' => 'No. Paspor',
                'field_expiry' => 'Berlaku s.d.',
                'field_docs' => 'Dokumen terkait',
                'not_filled' => 'Belum diisi',
                'docs_none' => 'Belum ada dokumen terhubung',
                'saved_encrypted' => 'Tersimpan',
                'cancelled_notice' => 'Pesanan ini telah dibatalkan sehingga data jamaah tidak dapat diubah lagi.',
                'rel_self' => 'Diri sendiri',
                'rel_spouse' => 'Suami / Istri',
                'rel_child' => 'Anak',
                'rel_parent' => 'Orang tua',
                'rel_sibling' => 'Saudara',
                'rel_other' => 'Lainnya',
                'msg_created' => 'Data jamaah berhasil ditambahkan.',
                'msg_updated' => 'Perubahan data jamaah berhasil disimpan.',
                'msg_deleted' => 'Data jamaah telah dihapus.',
                'msg_slot_full' => 'Semua kursi pada pesanan ini sudah terisi penuh.',
                'msg_cancelled' => 'Pesanan yang sudah dibatalkan tidak dapat diubah.',
            ],
            'en' => [
                'eyebrow' => 'Pilgrim Manifest',
                'title' => 'Traveler & Passport Details',
                'subtitle' => 'You may complete each pilgrim one at a time. Leave passport fields blank for now if still being issued.',
                'admin_hint' => 'Staff mode: You may enter or update details directly if a pilgrim sends ID/passport photos via WhatsApp.',
                'progress_label' => ':complete of :total pilgrim profiles complete',
                'add_btn' => 'Add Pilgrim',
                'fill_btn' => 'Enter Details',
                'edit_btn' => 'Edit Details',
                'delete_btn' => 'Remove',
                'confirm_delete_title' => 'Remove this pilgrim record?',
                'confirm_delete_note' => 'Uploaded documents remain stored safely and will not be deleted.',
                'confirm_delete_yes' => 'Yes, Remove',
                'cancel_btn' => 'Cancel',
                'save_btn' => 'Save Pilgrim Details',
                'saving_btn' => 'Saving...',
                'close_btn' => 'Dismiss',
                'slot_label' => 'Pilgrim :number',
                'empty_title' => 'Not completed yet',
                'empty_desc' => 'Select the button below to fill in this traveler profile.',
                'status_complete' => 'Complete',
                'status_passport_pending' => 'Passport pending',
                'status_passport_expiring' => 'Needs review',
                'status_incomplete' => 'Incomplete',
                'form_add_title' => 'Add Pilgrim',
                'form_edit_title' => 'Edit Pilgrim',
                'label_name' => 'Full Name (As on Passport / ID)',
                'help_name' => 'Write without titles, matching the official document. Auto-converted to uppercase.',
                'placeholder_name' => 'Example: AHMAD HASSAN',
                'label_gender' => 'Gender',
                'gender_placeholder' => 'Select gender',
                'gender_male' => 'Male',
                'gender_female' => 'Female',
                'label_birth_date' => 'Date of Birth',
                'label_relationship' => 'Relationship to Booker',
                'relationship_placeholder' => 'Select relationship',
                'label_nationality' => 'Nationality',
                'label_phone' => 'Phone / WhatsApp (Optional)',
                'help_phone' => 'Optional for children or if using the booker number.',
                'label_nik' => 'National ID / NIK (Optional)',
                'help_nik_new' => '16 digits. Stored encrypted and masked after saving.',
                'help_nik_saved' => 'Already saved securely. Leave blank to keep the existing number.',
                'label_passport' => 'Passport Number (Optional)',
                'help_passport_new' => 'Leave blank if your passport is still in process.',
                'help_passport_saved' => 'Already saved securely. Leave blank to keep the existing number.',
                'label_passport_expiry' => 'Passport Expiry Date',
                'help_passport_expiry' => 'Must ideally remain valid for at least 6 months from departure.',
                'passport_expired_warn' => 'Passport expires before departure. Please arrange renewal promptly.',
                'passport_expiring_warn' => 'Passport has less than 6 months validity from departure. Please review renewal.',
                'passport_pending_note' => 'Passport details can be added later before visa submission.',
                'field_birth' => 'Birth Date',
                'field_nik' => 'National ID',
                'field_passport' => 'Passport No.',
                'field_expiry' => 'Valid Until',
                'field_docs' => 'Linked docs',
                'not_filled' => 'Not provided',
                'docs_none' => 'No linked documents yet',
                'saved_encrypted' => 'Saved',
                'cancelled_notice' => 'This booking has been cancelled and can no longer be edited.',
                'rel_self' => 'Self',
                'rel_spouse' => 'Spouse',
                'rel_child' => 'Child',
                'rel_parent' => 'Parent',
                'rel_sibling' => 'Sibling',
                'rel_other' => 'Other',
                'msg_created' => 'Pilgrim details added.',
                'msg_updated' => 'Pilgrim details updated.',
                'msg_deleted' => 'Pilgrim record removed.',
                'msg_slot_full' => 'All pilgrim seats for this booking are already filled.',
                'msg_cancelled' => 'Cancelled bookings cannot be edited.',
            ],
            'ar' => [
                'eyebrow' => 'بيانات المعتمرين',
                'title' => 'قائمة المسافرين والجوازات',
                'subtitle' => 'يمكن إدخال البيانات تباعاً لكل معتمر. يمكن ترك بيانات الجواز فارغة حالياً واستكمالها لاحقاً.',
                'admin_hint' => 'وضع الموظف: يمكنك إدخال أو تعديل البيانات مباشرة عند استلام الصور عبر واتساب.',
                'progress_label' => 'اكتمل :complete من أصل :total معتمر',
                'add_btn' => 'إضافة معتمر',
                'fill_btn' => 'إدخال البيانات',
                'edit_btn' => 'تعديل',
                'delete_btn' => 'حذف',
                'confirm_delete_title' => 'حذف بيانات هذا المعتمر؟',
                'confirm_delete_note' => 'تبقى المستندات المرفوعة محفوظة بأمان ولن يتم حذفها.',
                'confirm_delete_yes' => 'نعم، حذف',
                'cancel_btn' => 'إلغاء',
                'save_btn' => 'حفظ البيانات',
                'saving_btn' => 'جاري الحفظ...',
                'close_btn' => 'إغلاق',
                'slot_label' => 'معتمر :number',
                'empty_title' => 'لم تُستكمل البيانات بعد',
                'empty_desc' => 'اضغط على الزر أدناه لإدخال بيانات هذا المسافر.',
                'status_complete' => 'مكتمل',
                'status_passport_pending' => 'الجواز لاحقاً',
                'status_passport_expiring' => 'يحتاج مراجعة',
                'status_incomplete' => 'غير مكتمل',
                'form_add_title' => 'إضافة بيانات معتمر',
                'form_edit_title' => 'تعديل بيانات معتمر',
                'label_name' => 'الاسم الكامل (مطابق للجواز / الهوية)',
                'help_name' => 'يُكتب بدون ألقاب ومطابقاً للوثيقة الرسمية.',
                'placeholder_name' => 'مثال: AHMAD HASSAN',
                'label_gender' => 'الجنس',
                'gender_placeholder' => 'اختر الجنس',
                'gender_male' => 'ذكر',
                'gender_female' => 'أنثى',
                'label_birth_date' => 'تاريخ الميلاد',
                'label_relationship' => 'صلة القرابة بصاحب الحجز',
                'relationship_placeholder' => 'اختر الصلة',
                'label_nationality' => 'الجنسية',
                'label_phone' => 'رقم الجوال / واتساب (اختياري)',
                'help_phone' => 'اختياري للأطفال أو عند استخدام رقم صاحب الحجز.',
                'label_nik' => 'رقم الهوية الوطنية (اختياري)',
                'help_nik_new' => 'يُحفظ مشفراً ولا يُعرض كاملاً بعد الحفظ.',
                'help_nik_saved' => 'تم حفظ الرقم بأمان. اترك الحقل فارغاً للإبقاء عليه.',
                'label_passport' => 'رقم جواز السفر (اختياري)',
                'help_passport_new' => 'يمكن تركه فارغاً إذا كان الجواز قيد الإصدار.',
                'help_passport_saved' => 'تم حفظ رقم الجواز بأمان. اترك الحقل فارغاً للإبقاء عليه.',
                'label_passport_expiry' => 'تاريخ انتهاء الجواز',
                'help_passport_expiry' => 'يُفضّل أن يكون صالحاً لمدة 6 أشهر على الأقل من تاريخ المغادرة.',
                'passport_expired_warn' => 'الجواز منتهي الصلاحية قبل المغادرة. يرجى التجديد.',
                'passport_expiring_warn' => 'صلاحية الجواز أقل من 6 أشهر من تاريخ المغادرة. يرجى المراجعة.',
                'passport_pending_note' => 'يمكن استكمال بيانات الجواز لاحقاً قبل إصدار التأشيرة.',
                'field_birth' => 'تاريخ الميلاد',
                'field_nik' => 'رقم الهوية',
                'field_passport' => 'رقم الجواز',
                'field_expiry' => 'صالح حتى',
                'field_docs' => 'المستندات المرتبطة',
                'not_filled' => 'غير مدخل',
                'docs_none' => 'لا توجد مستندات مرتبطة بعد',
                'saved_encrypted' => 'محفوظ',
                'cancelled_notice' => 'تم إلغاء هذا الحجز ولا يمكن تعديل بيانات المعتمرين.',
                'rel_self' => 'صاحب الحجز',
                'rel_spouse' => 'زوج / زوجة',
                'rel_child' => 'ابن / ابنة',
                'rel_parent' => 'أب / أم',
                'rel_sibling' => 'أخ / أخت',
                'rel_other' => 'أخرى',
                'msg_created' => 'تمت إضافة بيانات المعتمر.',
                'msg_updated' => 'تم تحديث بيانات المعتمر.',
                'msg_deleted' => 'تم حذف سجل المعتمر.',
                'msg_slot_full' => 'تم ملء جميع المقاعد في هذا الحجز.',
                'msg_cancelled' => 'لا يمكن تعديل الحجوزات الملغاة.',
            ],
        ];

        return $dict[$locale] ?? $dict['id'];
    }
}