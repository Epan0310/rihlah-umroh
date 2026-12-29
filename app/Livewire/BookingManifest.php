<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\BookingPilgrim;
use App\Models\User;
use App\Services\PilgrimManifestService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;

class BookingManifest extends Component
{
    #[Locked]
    public int $bookingId;

    #[Locked]
    public bool $isAdminContext = false;

    #[Locked]
    public ?int $editingPilgrimId = null;

    #[Locked]
    public ?int $confirmDeleteId = null;

    #[Locked]
    public bool $editingHasNik = false;

    #[Locked]
    public bool $editingHasPassport = false;

    public bool $showForm = false;

    public string $fullName = '';

    public string $gender = '';

    public string $birthDate = '';

    public string $nationality = 'Indonesia';

    public string $phone = '';

    public string $relationship = '';

    public string $nik = '';

    public string $passportNumber = '';

    public string $passportExpiryDate = '';

    public ?string $feedbackMessage = null;

    public string $feedbackType = 'success';

    public function mount(int $bookingId, bool $isAdmin = false): void
    {
        $this->bookingId = $bookingId;
        $this->isAdminContext = $isAdmin;

        $this->resolveAuthorizedBooking();
    }

    #[On('booking-documents-updated')]
    public function refreshManifest(): void
    {
        // Trigger re-render agar jumlah dokumen terkait per jamaah langsung sinkron
    }

    public function startCreate(PilgrimManifestService $service): void
    {
        $booking = $this->resolveAuthorizedBooking();
        $t = $service->labels(app()->getLocale());

        if (!$this->canEditBooking($booking)) {
            $this->setFeedback($t['msg_cancelled'], 'error');

            return;
        }

        if ($booking->pilgrims()->count() >= (int) $booking->pax_count) {
            $this->setFeedback($t['msg_slot_full'], 'error');

            return;
        }

        $this->resetFormState();
        $this->relationship = $booking->pilgrims()->count() === 0 ? 'self' : '';
        $this->nationality = 'Indonesia';
        $this->showForm = true;
        $this->feedbackMessage = null;
    }

    public function startEdit(int $pilgrimId, PilgrimManifestService $service): void
    {
        $booking = $this->resolveAuthorizedBooking();
        $t = $service->labels(app()->getLocale());

        if (!$this->canEditBooking($booking)) {
            $this->setFeedback($t['msg_cancelled'], 'error');

            return;
        }

        $pilgrim = BookingPilgrim::query()
            ->where('booking_id', $booking->id)
            ->findOrFail($pilgrimId);

        $this->resetFormState();
        $this->editingPilgrimId = $pilgrim->id;
        $this->fullName = (string) $pilgrim->full_name;
        $this->gender = (string) ($pilgrim->gender ?? '');
        $this->birthDate = $pilgrim->birth_date?->format('Y-m-d') ?? '';
        $this->nationality = (string) ($pilgrim->nationality ?? 'Indonesia');
        $this->phone = (string) ($pilgrim->phone ?? '');
        $this->relationship = (string) ($pilgrim->relationship ?? '');
        $this->passportExpiryDate = $pilgrim->passport_expiry_date?->format('Y-m-d') ?? '';
        $this->editingHasNik = $service->hasEncryptedValue($pilgrim, 'nik');
        $this->editingHasPassport = $service->hasEncryptedValue($pilgrim, 'passport_number');
        $this->showForm = true;
        $this->feedbackMessage = null;
    }

    public function cancelForm(): void
    {
        $this->resetFormState();
        $this->showForm = false;
    }

    public function savePilgrim(PilgrimManifestService $service): void
    {
        $booking = $this->resolveAuthorizedBooking();
        $actor = Auth::user();
        $actor?->loadMissing('role');
        $t = $service->labels(app()->getLocale());

        if (!$this->canEditBooking($booking)) {
            $this->setFeedback($t['msg_cancelled'], 'error');

            return;
        }

        $this->fullName = $service->normalizeName($this->fullName);
        $this->nik = $service->normalizeDigits($this->nik) ?? '';
        $this->passportNumber = $service->normalizePassport($this->passportNumber) ?? '';
        $this->phone = trim($this->phone);
        $this->nationality = trim($this->nationality) !== '' ? trim($this->nationality) : 'Indonesia';

        $this->validate([
            'fullName' => ['required', 'string', 'min:3', 'max:140'],
            'gender' => ['required', Rule::in(PilgrimManifestService::GENDERS)],
            'birthDate' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'nationality' => ['required', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'relationship' => ['required', Rule::in(PilgrimManifestService::RELATIONSHIPS)],
            'nik' => ['nullable', 'regex:/^[0-9]{16}$/'],
            'passportNumber' => ['nullable', 'regex:/^[A-Z0-9]{6,20}$/'],
            'passportExpiryDate' => ['nullable', 'date', 'after:2000-01-01'],
        ], [
            'fullName.required' => 'Nama lengkap wajib diisi sesuai paspor atau KTP.',
            'fullName.min' => 'Nama lengkap minimal 3 karakter.',
            'gender.required' => 'Pilih jenis kelamin.',
            'birthDate.required' => 'Tanggal lahir wajib diisi.',
            'birthDate.before' => 'Tanggal lahir harus sebelum hari ini.',
            'phone.regex' => 'Format nomor HP tidak valid.',
            'relationship.required' => 'Pilih hubungan dengan pemesan.',
            'nik.regex' => 'NIK harus tepat 16 digit angka.',
            'passportNumber.regex' => 'Nomor paspor terdiri dari 6-20 huruf atau angka tanpa spasi.',
            'passportExpiryDate.date' => 'Format tanggal masa berlaku paspor tidak valid.',
        ]);

        if (($this->passportNumber !== '' || $this->editingHasPassport) && $this->passportExpiryDate === '') {
            $this->addError('passportExpiryDate', 'Isi tanggal masa berlaku paspor agar kami dapat mengecek syarat keberangkatan.');

            return;
        }

        $isUpdate = $this->editingPilgrimId !== null;

        try {
            $service->savePilgrim($booking, $this->editingPilgrimId, [
                'full_name' => $this->fullName,
                'gender' => $this->gender,
                'birth_date' => $this->birthDate,
                'nationality' => $this->nationality,
                'phone' => $this->phone,
                'relationship' => $this->relationship,
                'nik' => $this->nik,
                'passport_number' => $this->passportNumber,
                'passport_expiry_date' => $this->passportExpiryDate,
            ], $actor instanceof User ? $actor : null);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'slot_full') {
                $this->setFeedback($t['msg_slot_full'], 'error');
                $this->cancelForm();

                return;
            }

            throw $e;
        }

        $this->cancelForm();
        $this->setFeedback($isUpdate ? $t['msg_updated'] : $t['msg_created'], 'success');
        $this->dispatch('manifest-updated');
    }

    public function requestDelete(int $pilgrimId): void
    {
        $booking = $this->resolveAuthorizedBooking();

        if (!$this->canEditBooking($booking)) {
            return;
        }

        BookingPilgrim::query()
            ->where('booking_id', $booking->id)
            ->findOrFail($pilgrimId);

        $this->confirmDeleteId = $pilgrimId;
    }

    public function cancelDelete(): void
    {
        $this->confirmDeleteId = null;
    }

    public function deletePilgrim(PilgrimManifestService $service): void
    {
        $booking = $this->resolveAuthorizedBooking();
        $actor = Auth::user();
        $actor?->loadMissing('role');
        $t = $service->labels(app()->getLocale());

        if (!$this->canEditBooking($booking) || $this->confirmDeleteId === null) {
            return;
        }

        $deletedId = $this->confirmDeleteId;
        $service->deletePilgrim($booking, $deletedId, $actor instanceof User ? $actor : null);

        if ($this->editingPilgrimId === $deletedId) {
            $this->cancelForm();
        }

        $this->confirmDeleteId = null;
        $this->setFeedback($t['msg_deleted'], 'success');
        $this->dispatch('manifest-updated');
    }

    public function clearFeedback(): void
    {
        $this->feedbackMessage = null;
    }

    public function render(PilgrimManifestService $service)
    {
        $booking = $this->resolveAuthorizedBooking();

        return view('livewire.booking-manifest', [
            'booking' => $booking,
            'summary' => $service->summary($booking),
            'canEdit' => $this->canEditBooking($booking),
            't' => $service->labels(app()->getLocale()),
            'relationships' => PilgrimManifestService::RELATIONSHIPS,
        ]);
    }

    private function resolveAuthorizedBooking(): Booking
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        $user->loadMissing('role');

        $booking = Booking::query()
            ->with(['departure', 'pilgrims.documents'])
            ->findOrFail($this->bookingId);

        if ($this->isAdminContext) {
            abort_unless($this->userCanManageManifest($user), 403);
        } else {
            abort_unless(
                $user->hasRole('jamaah') && (int) $booking->user_id === (int) $user->id,
                403
            );
        }

        return $booking;
    }

    private function userCanManageManifest(User $user): bool
    {
        return $user->hasRole(['admin', 'sales']);
    }

    private function canEditBooking(Booking $booking): bool
    {
        return $booking->status !== 'cancelled';
    }

    private function resetFormState(): void
    {
        $this->resetValidation();
        $this->editingPilgrimId = null;
        $this->editingHasNik = false;
        $this->editingHasPassport = false;
        $this->fullName = '';
        $this->gender = '';
        $this->birthDate = '';
        $this->nationality = 'Indonesia';
        $this->phone = '';
        $this->relationship = '';
        $this->nik = '';
        $this->passportNumber = '';
        $this->passportExpiryDate = '';
        $this->confirmDeleteId = null;
    }

    private function setFeedback(string $message, string $type): void
    {
        $this->feedbackMessage = $message;
        $this->feedbackType = $type;
    }
}