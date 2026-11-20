<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::get('/__proxy-probe', fn () => response()->json([
        'url' => url('/x'),
        'secure' => request()->isSecure(),
    ]));
});

test('a spoofed X-Forwarded-Host does not change generated urls', function () {
    $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])
        ->getJson('/__proxy-probe')
        ->assertOk()
        ->assertJsonMissing(['url' => 'http://evil.example/x'])
        ->assertJsonPath('url', fn (string $url) => ! str_contains($url, 'evil.example'));
});

test('X-Forwarded-Proto from the proxy is still honoured for https detection', function () {
    $this->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->getJson('/__proxy-probe')
        ->assertOk()
        ->assertJsonPath('secure', true);
});
