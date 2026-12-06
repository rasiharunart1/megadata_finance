<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * @param  string  $width  lebar kartu: sm (login, OTP) | lg (form daftar)
     * @param  string  $title  judul tab browser
     */
    public function __construct(public string $width = 'sm', public string $title = 'Masuk') {}

    public function render(): View
    {
        return view('layouts.guest');
    }
}
