<?php

use App\Models\User;

// Regression: di belakang reverse proxy (Cloudflare/nginx) yang terminasi HTTPS,
// Laravel harus trust X-Forwarded-Proto agar route()/url() menghasilkan https://.
// Tanpa TrustProxies, form action digenerate http:// -> mixed-content warning
// dan body POST hilang saat redirect http -> https (menyebabkan 405 bulk-destroy).

it('generates https URLs when behind a trusted proxy', function () {
    $response = $this->get('/login', ['X-Forwarded-Proto' => 'https']);

    $response->assertOk();
    expect($response->getContent())->toContain('action="https://');
});

it('generates http URLs when not behind a proxy', function () {
    $response = $this->get('/login');

    $response->assertOk();
    expect($response->getContent())->toContain('action="http://');
});
