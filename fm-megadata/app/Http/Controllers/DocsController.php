<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->user()->role;

        return view('docs.index', compact('role'));
    }
}
