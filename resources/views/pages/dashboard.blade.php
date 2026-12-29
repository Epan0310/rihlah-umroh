<?php

use App\Models\Article;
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
            'articles_published' => Article::where('status', 'published')->count(),
            'articles_total' => Article::count(),
            'articles_views' => (int) Article::sum('views_count'),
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

<div class="space-y-6 text-start">
    @php
        $l = ['locale' => app()->getLocale()];
        $pending = $stats['bookings_pending_verification'];
        $menus = array_filter([
            $canBookings ? ['admin.bookings', 'Booking & pembayaran', 'Cek bukti transfer dan data jamaah'] : null,
            $canCatalog ? ['admin.packages', 'Paket perjalanan', 'Tambah atau ubah paket dan jadwal'] : null,
            $canCatalog ? ['dashboard.articles.index', 'Artikel & jurnal', 'Kelola panduan, foto sampul, dan multi-bahasa'] : null,
            $canCatalog ? ['admin.homepage', 'Halaman beranda', 'Atur bagian yang tampil di website'] : null,
        ]);
        $cards = [
            ['Paket tayang', $stats['packages_published'] . ' / ' . $stats['packages_total']],
            ['Artikel tayang', $stats['articles_published'] . ' / ' . $stats['articles_total']],
            ['Total pembaca artikel', number_format($stats['articles_views'], 0, ',', '.')],
            ['Bagian beranda aktif', $stats['sections_visible'] . ' / ' . $stats['sections_total']],
            ['Destinasi aktif', $stats['destinations']],
            ['Konten menunggu review', $stats['spiritual_review']],
            ['Lead baru', $stats['leads_new']],
            ['Total booking', $stats['bookings_total']],
        ];
    @endphp

    <section class="rounded-3xl bg-[#0c3b32] p-6 text-white sm:p-10">
        <p class="text-sm text-[#e6cc93]">{{ $user->role?->name }}</p>
        <h1 class="font-display mt-1 text-3xl sm:text-4xl">Assalamu’alaikum, {{ $user->name }}</h1>
        @if ($canBookings)
            <div class="mt-6 flex flex-wrap items-end justify-between gap-4 border-t border-white/15 pt-5">
                <div>
                    <p class="text-sm text-white/75">Dana terverifikasi</p>
                    <p class="font-display text-3xl sm:text-5xl">Rp
                        {{ number_format($stats['bookings_collected'], 0, ',', '.') }}</p>
                </div>
                <a wire:navigate.hover href="{{ route('admin.bookings', $l) }}"
                    class="rounded-full bg-[#e6cc93] px-6 py-3 text-sm font-semibold text-[#0b1f19] hover:bg-white">
                    {{ $pending > 0 ? "Verifikasi $pending pembayaran" : 'Lihat semua booking' }}
                </a>
            </div>
        @endif
    </section>

    @if ($menus)
        <nav aria-label="Menu cepat" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($menus as [$route, $title, $desc])
                <a wire:navigate.hover href="{{ route($route, $l) }}"
                    class="rounded-2xl border border-hairline bg-surface p-5 transition hover:border-warm hover:shadow-lg">
                    <span class="block font-semibold text-ink">{{ $title }}</span>
                    <span class="mt-1 block text-sm text-ink-muted">{{ $desc }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-hairline bg-hairline lg:grid-cols-4">
        @foreach ($cards as [$label, $value])
            <div class="bg-surface p-5">
                <dt class="text-sm text-ink-muted">{{ $label }}</dt>
                <dd class="font-display mt-1 text-3xl text-ink">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($recentLogs->isNotEmpty())
        <section class="overflow-hidden rounded-2xl border border-hairline bg-surface">
            <h2 class="font-display px-5 py-4 text-xl">Aktivitas terbaru</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="bg-surface-alt text-ink-muted">
                        <tr>@foreach (['Aksi', 'Pelaku', 'Peran', 'Waktu'] as $h)
                        <th class="px-5 py-3 text-start font-medium">{{ $h }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="px-5 py-3 text-ink">{{ $log->action }}</td>
                                <td class="px-5 py-3">{{ $log->actor?->name ?? 'System' }}</td>
                                <td class="px-5 py-3 text-warm">{{ $log->actor_role ?? '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-muted">
                                    {{ $log->created_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <details class="rounded-2xl border border-hairline bg-surface p-5">
        <summary class="font-medium">Hak akses akun saya</summary>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($user->role?->permissions ?? [] as $permission)
                <x-ui.badge variant="muted">{{ $permission->slug }}</x-ui.badge>
            @endforeach
        </div>
    </details>
</div>