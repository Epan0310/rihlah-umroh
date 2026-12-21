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

        Route::livewire('/portal', 'pages::portal')
            ->middleware(['auth', 'role:jamaah'])
            ->name('portal');
    });