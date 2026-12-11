<?php

namespace App\Http\Controllers;

use App\Services\TenantBienvenidaService;
use Illuminate\Http\Request;

class TenantBienvenidaController extends Controller
{
    public function __invoke(Request $request, TenantBienvenidaService $bienvenida)
    {
        $user = $request->user();
        if ($user->debe_cambiar_password || ! $bienvenida->pagoConfirmado((int) $user->tenant_id)) {
            return redirect()->route('onboarding.show');
        }
        return view('tenant.bienvenida', ['tenant' => $user->tenant]);
    }
}
