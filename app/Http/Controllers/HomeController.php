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
            // v45: الموقع بيعرض 6 دكاترة كحد أقصى (السقف مفروض في الكويري نفسه مش في الواجهة بس)
            'doctors' => Doctor::with('account:id,avatar_path')->where('is_active', true)->where('is_featured', true)->ordered()->limit(Doctor::SITE_LIMIT)->get(),
            'services' => Service::where('is_active', true)->get(),
            'totalDoctors' => Doctor::where('is_active', true)->count(),
        ]);
    }

    /** كل الأطباء الظاهرين (حتى اللي مش مميزين في الرئيسية) */
    public function doctors()
    {
        return view('doctors', [
            'doctors' => Doctor::with(['account:id,avatar_path', 'specialtyModel:id,name'])
                ->where('is_active', true)->ordered()->get()->groupBy(fn ($d) => $d->specialtyModel->name ?? $d->specialty),
        ]);
    }

    /** صفحة عامة لكل دكتور (نبذة + تخصص + أقرب ميعاد). الدكتور غير النشط = 404 */
    public function doctor(Doctor $doctor)
    {
        abort_unless($doctor->is_active, 404);
        $doctor->load(['account:id,avatar_path', 'specialtyModel:id,name']);

        return view('doctor', ['doctor' => $doctor, 'services' => Service::where('is_active', true)->get()]);
    }

    /** خريطة الموقع: الصفحات العامة + صفحات الأطباء النشطين بس */
    public function sitemap()
    {
        $urls = [route('home'), route('doctors.all'), route('booking.create'), route('privacy')];
        foreach (Doctor::where('is_active', true)->get(['id']) as $d) {
            $urls[] = route('doctors.show', $d->id);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>'.e($u).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
