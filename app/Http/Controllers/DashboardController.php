<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function index()
    {
        // dashboard hanya judul & sambutan, tanpa statistik
        return view('dashboard');
    }
}
