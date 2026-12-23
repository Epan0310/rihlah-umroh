<?php

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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

        Route::livewire('/pembayaran/{code}', 'pages::payment')
            ->name('payment.show');

        Route::livewire('/login', 'pages::login')->name('login');
        Route::livewire('/invite/{token}', 'pages::invite-accept')->name('invite.accept');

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

        Route::livewire('/dashboard/packages', 'pages::admin-packages')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.packages');

        Route::livewire('/dashboard/homepage', 'pages::admin-homepage')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.homepage');

        Route::livewire('/dashboard/destinations', 'pages::admin-destinations')
            ->middleware(['auth', 'role:admin,content_manager'])
            ->name('admin.destinations');

        Route::livewire('/portal', 'pages::portal')
            ->middleware(['auth', 'role:jamaah'])
            ->name('portal');
    });