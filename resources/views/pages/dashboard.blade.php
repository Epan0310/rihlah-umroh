<?php

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\HomepageSection;
use App\Models\Lead;
use App\Models\Package;
use App\Models\SpiritualContent;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public function render()
    {
        $user = Auth::user()->load('role.permissions');
        $canViewAudit = $user->hasPermission('audit.view');
        $canCatalog = $user->hasRole(['admin', 'content_manager']);
        $canBookings = $user->hasRole(['admin', 'sales']);

        $stats = [
            'packages_published' => Package::where('status', 'published')->count(),
            'packages_total' => Package::count(),
            'sections_visible' => HomepageSection::where('is_visible', true)->count(),
            'sections_total' => HomepageSection::count(),
            'destinations' => Destination::where('is_active', true)->count(),
            'spiritual_review' => SpiritualContent::where('status', 'in_review')->count(),
            'leads_new' => Lead::where('status', 'new')->count(),
            'bookings_total' => Booking::count(),
            'bookings_pending_verification' => Booking::where('status', 'pending_verification')->count(),
            'bookings_collected' => (int) Booking::sum('paid_amount'),
        ];

        $recentLogs = $canViewAudit
            ? AuditLog::with('actor')->latest('created_at')->limit(6)->get()
            : collect();

        return $this->view([
            'user' => $user,
            'stats' => $stats,
            'recentLogs' => $recentLogs,
            'canCatalog' => $canCatalog,
            'canBookings' => $canBookings,
        ])->layout('layouts.admin')->title('Ringkasan Admin — RIHLAH');
    }
};
?>

<div class="space-y-8 text-start">
    <div class="rihlah-panel-in flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                Admin Console · {{ $user->role?->name }}
            </p>
            <h1
                class="font-display mt-1.5 text-4xl font-normal tracking-[-0.02em] text-ink rtl:font-sans rtl:text-3xl rtl:font-semibold">
                Selamat datang, {{ $user->name }}
            </h1>
            <p class="mt-1.5 text-sm text-ink-muted">
                Seluruh angka di bawah ditarik langsung dari database MySQL Rihlah.
            </p>
        </div>

        @if ($canCatalog || $canBookings)
            <div class="flex flex-wrap gap-2.5">
                @if ($canBookings && !$canCatalog)
                    <x-ui.button wire:navigate.hover href="{{ route('admin.bookings', ['locale' => app()->getLocale()]) }}" size="sm">
                        Verifikasi Pembayaran
                        @if ($stats['bookings_pending_verification'] > 0)
                            ({{ $stats['bookings_pending_verification'] }})
                        @endif
                    </x-ui.button>
                @elseif ($canBookings)
                    <x-ui.button wire:navigate.hover href="{{ route('admin.bookings', ['locale' => app()->getLocale()]) }}" variant="outline"
                        size="sm">
                        Verifikasi Pembayaran
                        @if ($stats['bookings_pending_verification'] > 0)
                            ({{ $stats['bookings_pending_verification'] }})
                        @endif
                    </x-ui.button>
                @endif

                @if ($canCatalog)
                    <x-ui.button wire:navigate.hover href="{{ route('admin.homepage', ['locale' => app()->getLocale()]) }}" variant="outline"
                        size="sm">
                        Atur Beranda
                    </x-ui.button>
                    <x-ui.button wire:navigate.hover href="{{ route('admin.packages', ['locale' => app()->getLocale()]) }}" size="sm">
                        Kelola Paket
                    </x-ui.button>
                @endif
            </div>
        @endif
    </div>

    @if ($canBookings && $stats['bookings_pending_verification'] > 0)
        <div
            class="rihlah-panel-in flex flex-col items-start justify-between gap-3 rounded-xl border border-warm/45 bg-surface px-5 py-4 sm:flex-row sm:items-center">
            <div class="space-y-0.5">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-warm">Perlu Tindakan</p>
                <p class="text-sm text-ink">
                    Ada <strong class="font-mono">{{ $stats['bookings_pending_verification'] }}</strong> bukti transfer yang
                    sedang menunggu verifikasi Anda.
                </p>
            </div>
            <x-ui.button wire:navigate.hover href="{{ route('admin.bookings', ['locale' => app()->getLocale()]) }}" size="sm">
                Buka Verifikasi
            </x-ui.button>
        </div>
    @endif

    {{-- Stat Cards --}}
    <div class="rihlah-stagger grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Paket Tayang</p>
            <p class="font-display mt-2 text-4xl text-ink">{{ $stats['packages_published'] }}<span
                    class="font-sans text-base text-ink-soft"> / {{ $stats['packages_total'] }}</span></p>
            <p class="mt-1 text-xs text-ink-muted">Siap tampil di katalog</p>
        </x-ui.card>

        <x-ui.card>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Section Beranda</p>
            <p class="font-display mt-2 text-4xl text-ink">{{ $stats['sections_visible'] }}<span
                    class="font-sans text-base text-ink-soft"> / {{ $stats['sections_total'] }}</span></p>
            <p class="mt-1 text-xs text-ink-muted">Status aktif / terlihat</p>
        </x-ui.card>

        <x-ui.card>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Destinasi Aktif</p>
            <p class="font-display mt-2 text-4xl text-ink">{{ $stats['destinations'] }}</p>
            <p class="mt-1 text-xs text-ink-muted">Titik ziarah Haramain</p>
        </x-ui.card>

        <x-ui.card>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Menunggu Tinjauan</p>
            <p class="font-display mt-2 text-4xl text-ink">{{ $stats['spiritual_review'] }}</p>
            <p class="mt-1 text-xs text-ink-muted">Konten ibadah (in_review)</p>
        </x-ui.card>
    </div>

    {{-- Secondary Row --}}
    <div class="rihlah-panel-in grid gap-5 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Akses Cepat Manajemen</h2>
                <span class="font-mono text-[11px] text-ink-soft">
                    {{ $stats['leads_new'] }} leads · {{ $stats['bookings_total'] }} booking
                    @if ($stats['bookings_pending_verification'] > 0)
                        · <span class="text-warm">{{ $stats['bookings_pending_verification'] }} perlu cek</span>
                    @endif
                </span>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                @if ($canCatalog)
                    <a wire:navigate.hover href="{{ route('admin.packages', ['locale' => app()->getLocale()]) }}"
                        class="rihlah-card-lift group rounded-lg border border-hairline bg-canvas p-4">
                        <p class="font-medium text-ink">Manajemen Paket Umrah</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">Tambah atau ubah foto sampul, harga
                            Quad/Triple/Double, kuota, hotel, dan teks ID/EN/AR.</p>
                    </a>

                    <a wire:navigate.hover href="{{ route('admin.homepage', ['locale' => app()->getLocale()]) }}"
                        class="rihlah-card-lift group rounded-lg border border-hairline bg-canvas p-4">
                        <p class="font-medium text-ink">Manajemen Beranda &amp; Situs</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">Ganti foto hero, judul multi-bahasa, toggle
                            section, serta kontak dan disclaimer footer.</p>
                    </a>
                @endif

                @if ($canBookings)
                    <a wire:navigate.hover href="{{ route('admin.bookings', ['locale' => app()->getLocale()]) }}"
                        class="rihlah-card-lift group rounded-lg border bg-canvas p-4 sm:col-span-2 {{ $stats['bookings_pending_verification'] > 0 ? 'border-warm/45' : 'border-hairline' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-medium text-ink">Booking &amp; Verifikasi Pembayaran</p>
                            <span class="font-mono text-xs text-warm" dir="ltr">
                                Terverifikasi: Rp {{ number_format($stats['bookings_collected'], 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                            Cek bukti transfer privat, setujui DP atau Pelunasan (otomatis memindahkan kuota hold ke
                            terjual), atau tolak bukti beserta alasannya.
                        </p>
                    </a>
                @endif

                @if (!$canCatalog && !$canBookings)
                    <div class="rounded-lg border border-hairline bg-canvas p-4 sm:col-span-2">
                        <p class="text-sm text-ink-muted">Peran Anda saat ini memiliki akses terbatas. Modul operasional
                            sesuai peran akan aktif pada M3–M4.</p>
                    </div>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card>
            <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Izin Peran Aktif</h2>
            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($user->role?->permissions ?? [] as $permission)
                    <x-ui.badge variant="muted">{{ $permission->slug }}</x-ui.badge>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    @if ($recentLogs->isNotEmpty())
        <x-ui.card padding="p-0" class="rihlah-reveal overflow-hidden">
            <div class="border-b border-hairline px-5 py-4">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Aktivitas Sistem Terbaru (Audit Log)
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead
                        class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                        <tr>
                            <th class="px-5 py-3 text-start font-medium">Aksi</th>
                            <th class="px-5 py-3 text-start font-medium">Aktor</th>
                            <th class="px-5 py-3 text-start font-medium">Role</th>
                            <th class="px-5 py-3 text-start font-medium">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($recentLogs as $log)
                            <tr class="transition-colors hover:bg-surface-alt/40">
                                <td class="px-5 py-3 font-mono text-ink">{{ $log->action }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $log->actor?->name ?? 'System' }}</td>
                                <td class="px-5 py-3 font-mono text-warm">{{ $log->actor_role ?? '—' }}</td>
                                <td class="px-5 py-3 font-mono text-ink-soft" dir="ltr">
                                    {{ $log->created_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>