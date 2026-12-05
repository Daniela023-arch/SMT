<?php

use App\Models\User;
use App\Services\TenantUserIdService;
it('reserves an ID beyond all central users for a new tenant account', function (): void {
    $user = User::factory()->create();

    expect(app(TenantUserIdService::class)->reserve())->toBeGreaterThan((int) $user->getKey());
});
