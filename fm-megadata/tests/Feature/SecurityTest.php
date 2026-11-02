<?php

test('session_cookie_secure_by_default', function () {
    $env = file_get_contents(base_path('.env.example'));

    expect($env)->toContain('SESSION_SECURE_COOKIE=true');
});