<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Service;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            // الرئيسية بتعرض الأطباء "المميزين" بس، مرتبين حسب ترتيب الإدارة
            'doctors' => Doctor::with('account:id,avatar_path')->where('is_active', true)->where('is_featured', true)->ordered()->get(),
            'services' => Service::where('is_active', true)->get(),
            'totalDoctors' => Doctor::where('is_active', true)->count(),
        ]);
    }

    /** كل الأطباء الظاهرين (حتى اللي مش مميزين في الرئيسية) */
    public function doctors()
    {
        return view('doctors', [
            'doctors' => Doctor::with(['account:id,avatar_path', 'specialtyModel:id,name'])
                ->where('is_active', true)->ordered()->get()->groupBy(fn ($d) => $d->specialtyModel?->name ?? $d->specialty),
        ]);
    }
}
