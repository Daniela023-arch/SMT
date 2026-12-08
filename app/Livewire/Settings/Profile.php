<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\TenantUser;
use App\Models\TenantUserDirectory;
use Flux\Flux;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        abort_if($user->tienePerfilDeVentasRestringido(), 403);

        if ($user instanceof TenantUser && mb_strtolower($this->email) !== mb_strtolower((string) $user->email)
            && TenantUserDirectory::on('central')->where('email', mb_strtolower($this->email))
                ->where('tenant_user_id', '!=', $user->getKey())->exists()) {
            $this->addError('email', 'Ese correo ya está asociado a otra cuenta.');

            return;
        }

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user instanceof TenantUser) {
            TenantUserDirectory::on('central')->updateOrCreate(
                ['tenant_user_id' => (int) $user->getKey()],
                [
                    'tenant_id' => (int) $user->tenant_id,
                    'email' => mb_strtolower((string) $user->email),
                    'activo' => (bool) $user->activo,
                ],
            );
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Flux::toast(text: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        $user = Auth::user();

        return $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        $user = Auth::user();

        return ! $user->tienePerfilDeVentasRestringido() && (! $user instanceof MustVerifyEmail || $user->hasVerifiedEmail());
    }
}
