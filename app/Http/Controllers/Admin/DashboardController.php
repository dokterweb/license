<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;

class DashboardController extends Controller
{
    public function index()
    {
        $totalLicenses = License::count();

        $activeLicenses = License::where('status', 'active')
            ->count();

        $activatedLicenses = License::whereNotNull('activated_at')
            ->count();

        $revokedLicenses = License::where('status', 'revoked')
            ->count();

        $latestLicenses = License::with('product')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalLicenses',
            'activeLicenses',
            'activatedLicenses',
            'revokedLicenses',
            'latestLicenses'
        ));
    }
}
