<?php

namespace App\Http\Controllers;

use App\Models\HeroCarousel;
use App\Models\General\Announcement;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WebController extends Controller
{
    public function home()
    {
        return Inertia::render('Home',);
    }

    public function about()
    {
        return Inertia::render('About');
    }

    public function services()
    {
        return Inertia::render('Services');
    }

    public function announcements()
    {
        $announcements = Announcement::active()->get();

        return Inertia::render('Announcements', [
            'announcements' => $announcements,
        ]);
    }

    public function contact()
    {
        return Inertia::render('Contact');
    }

    public function procedures()
    {
        return Inertia::render('Procedures');
    }

    public function privacyPolicy()
    {
        return Inertia::render('PrivacyPolicy');
    }

    public function termsOfService()
    {
        return Inertia::render('TermsOfService');
    }
}
