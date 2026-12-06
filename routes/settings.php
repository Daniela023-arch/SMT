<?php

use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.context', 'active', 'password.changed'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', Profile::class)->name('profile.edit');
});

Route::middleware(['auth', 'tenant.context', 'active', 'verified', 'password.changed'])->group(function () {
    Route::livewire('settings/appearance', Appearance::class)->name('appearance.edit');
});

Route::middleware(['auth', 'tenant.context', 'active', 'verified', 'password.changed'])->group(function () {
    Route::livewire('settings/security', Security::class)
        ->name('security.edit');
});
