<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\TourPackageResource;
use App\Models\Booking;
use App\Models\TourPackage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the traveler's dashboard, with their newest bookings.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('User/Dashboard', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'member_since' => $user->created_at?->format('F Y'),
            ],
            'recentBookings' => $user->bookings()
                ->latest()
                ->latest('id')
                ->take(5)
                ->get()
                ->map(fn (Booking $booking) => BookingController::present($booking))
                ->all(),
            'recommendedPackages' => TourPackageResource::collection(
                TourPackage::query()->with('destination')->featured()->ordered()->take(3)->get()
            )->resolve(),
        ]);
    }
}
