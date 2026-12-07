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
            // v53: الموقع بيعرض الدكاترة بس (مش فنّيين/وحدات داخلية)
            'doctors' => Doctor::with('account:id,avatar_path')->where('is_active', true)->where('is_featured', true)->doctorsOnly()->ordered()->limit(Doctor::SITE_LIMIT)->get(),
            'services' => Service::bookable()->get(),
            'totalDoctors' => Doctor::where('is_active', true)->doctorsOnly()->count(),
        ]);
    }

    /** صفحة عامة لكل دكتور (نبذة + تخصص + أقرب ميعاد). الدكتور غير النشط = 404 */
    public function doctor(Doctor $doctor)
    {
        // v53: صفحة الدكتور العامة للدكاترة بس — الفني/الوحدة مش صفحات عامة
        abort_unless($doctor->is_active && $doctor->isDoctorProfile(), 404);
        $doctor->load(['account:id,avatar_path', 'specialtyModel:id,name']);

        return view('doctor', ['doctor' => $doctor, 'services' => Service::where('is_active', true)->get()]);
    }

    /** خريطة الموقع: الصفحات العامة + صفحات الأطباء النشطين بس */
    public function sitemap()
    {
        $urls = [route('home'), route('booking.create'), route('privacy')];
        foreach (Doctor::where('is_active', true)->doctorsOnly()->get(['id']) as $d) {
            $urls[] = route('doctors.show', $d->id);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>'.e($u).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
