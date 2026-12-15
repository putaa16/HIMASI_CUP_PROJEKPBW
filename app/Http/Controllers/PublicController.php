<?php

namespace App\Http\Controllers;

use App\Models\Competition;

class PublicController extends Controller
{
    public function home()
    {
        $lomba = Competition::where('active', true)->orderBy('name')->get();

        return view('home', compact('lomba'));
    }

    public function index()
    {
        return view('lomba.index', [
            'lomba' => Competition::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Competition $lomba)
    {
        abort_unless($lomba->active, 404);

        return view('lomba.show', compact('lomba'));
    }
}
