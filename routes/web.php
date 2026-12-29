<?php

use App\Livewire\Articles\Index as ArticlesIndex;
use App\Livewire\Articles\Show as ArticlesShow;
use App\Livewire\Dashboard\Articles\Form as DashboardArticlesForm;
use App\Livewire\Dashboard\Articles\Index as DashboardArticlesIndex;
use App\Models\BookingDocument;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect()->route('home', ['locale' => config('app.locale', 'id')]);
});

Route::prefix('{locale}')
    ->whereIn('locale', ['id', 'en', 'ar'])
    ->middleware('set-locale')
    ->group(function () {
        Route::livewire('/', 'pages::home')->name('home');

        Route::livewire('/paket/{slug}', 'pages::package-detail')
            ->name('packages.show');

        Route::get('/artikel', ArticlesIndex::class)
            ->name('articles.index');

        Route::get('/artikel/{slug}', ArticlesShow::class)
            ->name('articles.show');

        Route::livewire('/pembayaran/{code}', 'pages::payment')
            ->middleware('throttle:30,1')
            ->name('payment.show');

        Route::livewire('/login', 'pages::login')->name('login');

        Route::livewire('/lupa-password', 'pages::forgot-password')
            ->middleware('throttle:20,1')
            ->name('password.request');

        Route::livewire('/reset-password/{token}', 'pages::reset-password')
            ->middleware('throttle:20,1')
            ->name('password.reset');

        Route::livewire('/invite/{token}', 'pages::invite-accept')
            ->middleware('throttle:20,1')
            ->name('invite.accept');

        Route::post('/logout', function (Request $request, AuditLogService $audit) {
            $user = $request->user();

            if ($user) {
                $audit->log('auth.logout', $user, null, null, $user);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('home', ['locale' => app()->getLocale()]);
        })->middleware('auth')->name('logout');

        Route::livewire('/dashboard', 'pages::dashboard')
            ->middleware(['auth', 'role:admin,sales,content_manager,reviewer'])
            ->name('dashboard');

        Route::livewire('/dashboard/bookings', 'pages::admin-bookings')
            ->middleware(['auth', 'role:admin,sales'])
            ->name('admin.bookings');

        Route::get('/dashboard/bookings/proof/{document}', function (string $locale, BookingDocument $document) {
            abort_unless($document->document_type === 'payment_proof', 404);

            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk($document->disk ?: 'local');
            abort_unless($disk->exists($document->storage_path), 404);

            $headers = [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ];

            $inlineAllowed = in_array($document->mime_type, [
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ], true);

            if ($inlineAllowed && !request()->boolean('download')) {
                return $disk->response($document->storage_path, $document->original_name, $headers);
            }

            return $disk->download($document->storage_path, $document->original_name, $headers);
        })
            ->whereNumber('document')
            ->middleware(['auth', 'role:admin,sales'])
            ->name('admin.bookings.proof');

        Route::get('/dashboard/bookings/document/{document}', function (string $locale, BookingDocument $document) {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
            $disk = Storage::disk($document->disk ?: 'local');
            abort_unless($disk->exists($document->storage_path), 404);

            $headers = [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ];

            $inlineAllowed = in_array($document->mime_type, [
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ], true);

            if ($inlineAllowed && !request()->boolean('download')) {
                return $disk->response($document->storage_path, $document->original_name, $headers);
            }

            return $disk->download($document->storage_path, $document->original_name, $headers);
        })
            ->whereNumber('document')
            ->middleware(['auth', 'role:admin,sales'])
            ->name('admin.bookings.document');

        Route::livewire('/dashboard/packages', 'pages::admin-packages')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.packages');

        Route::livewire('/dashboard/homepage', 'pages::admin-homepage')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.homepage');

        Route::livewire('/dashboard/destinations', 'pages::admin-destinations')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.destinations');

        Route::prefix('dashboard/articles')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('dashboard.articles.')
            ->group(function () {
                Route::get('/', DashboardArticlesIndex::class)->name('index');
                Route::get('/create', DashboardArticlesForm::class)->name('create');
                Route::get('/{article}/edit', DashboardArticlesForm::class)
                    ->whereNumber('article')
                    ->name('edit');
            });

        Route::livewire('/portal', 'pages::portal')
            ->middleware(['auth', 'role:jamaah'])
            ->name('portal');

        Route::get('/portal/dokumen/{document}', function (string $locale, BookingDocument $document) {
            $document->loadMissing('booking');
            abort_unless(
                $document->booking && (int) $document->booking->user_id === (int) auth()->id(),
                403
            );

            $disk = Storage::disk($document->disk ?: 'local');
            abort_unless($disk->exists($document->storage_path), 404);

            $headers = [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=0, must-revalidate',
            ];

            $inlineAllowed = in_array($document->mime_type, [
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ], true);

            if ($inlineAllowed && !request()->boolean('download')) {
                return $disk->response($document->storage_path, $document->original_name, $headers);
            }

            return $disk->download($document->storage_path, $document->original_name, $headers);
        })
            ->whereNumber('document')
            ->middleware(['auth', 'role:jamaah'])
            ->name('portal.document');
    });