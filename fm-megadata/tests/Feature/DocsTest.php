<?php

use App\Models\User;

it('renders the docs page for an authenticated operator', function () {
    $user = User::factory()->create(['role' => 'operator']);

    $response = $this->actingAs($user)->get(route('docs.index'));

    $response->assertOk();
    $response->assertSee('Panduan Pengguna');
    $response->assertSee('Chart of Accounts');
});

it('renders the docs page for an admin role', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($user)->get(route('docs.index'));

    $response->assertOk();
    $response->assertSee('Peran & Hak Akses');
});

it('requires authentication to view docs', function () {
    $response = $this->get(route('docs.index'));

    $response->assertRedirect(route('login'));
});