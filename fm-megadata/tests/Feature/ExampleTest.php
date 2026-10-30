<?php

it('redirects guests to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/dashboard');

    $followUp = $this->get('/dashboard');
    $followUp->assertRedirect('/login');
});
