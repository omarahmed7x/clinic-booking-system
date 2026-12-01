<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Service;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            'doctors' => Doctor::where('is_active', true)->get(),
            'services' => Service::where('is_active', true)->get(),
        ]);
    }
}
