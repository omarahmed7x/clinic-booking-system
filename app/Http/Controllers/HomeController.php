<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Service;

class HomeController extends Controller
{
    public function index()
    {
        return view('home', [
            // The home page shows featured doctors only, ordered the way management set them
            // v45: the site shows 6 doctors at most (the cap is enforced in the query itself, not just in the interface)
            // v53: the site shows doctors only (not technicians or internal units)
            'doctors' => Doctor::with('account:id,avatar_path')->where('is_active', true)->where('is_featured', true)->doctorsOnly()->ordered()->limit(Doctor::SITE_LIMIT)->get(),
            'services' => Service::bookable()->get(),
            'totalDoctors' => Doctor::where('is_active', true)->doctorsOnly()->count(),
        ]);
    }

    /** A public page for each doctor (bio, specialty, nearest appointment). An inactive doctor is a 404 */
    public function doctor(Doctor $doctor)
    {
        // v53: the public doctor page exists for doctors only; a technician or a unit has no public pages
        abort_unless($doctor->is_active && $doctor->isDoctorProfile(), 404);
        $doctor->load(['account:id,avatar_path', 'specialtyModel:id,name']);

        return view('doctor', ['doctor' => $doctor, 'services' => Service::where('is_active', true)->get()]);
    }

    /** The sitemap: the public pages plus the active doctors' pages only */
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
