<?php

namespace App\Http\Controllers;

class BerandaController extends Controller
{
    public function index()
    {
        if (auth()->check()) {
            return redirect()->route('ringkasan');
        }

        return view('beranda.index');
    }
}