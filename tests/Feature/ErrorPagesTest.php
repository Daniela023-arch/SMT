<?php

use Illuminate\Support\Facades\Route;

it('renders branded pages for common browser errors', function (): void {
    foreach ([403, 404, 419, 422, 500] as $status) {
        Route::get('/__tests/errors/'.$status, fn () => abort($status));

        $this->get('/__tests/errors/'.$status)
            ->assertStatus($status)
            ->assertSee('MULTIVERSE')
            ->assertSee('ERROR '.$status);
    }
});

it('keeps API errors as JSON instead of rendering the browser page', function (): void {
    Route::get('/api/__tests/errors/404', fn () => abort(404));

    $this->getJson('/api/__tests/errors/404')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
