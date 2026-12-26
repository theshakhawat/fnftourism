<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreBookingRequest;
use App\Models\Booking;
use App\Models\TourPackage;
use App\Models\User;
use App\Notifications\BookingPlaced;
use App\Notifications\BookingRequested;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class BookingController extends Controller
{
    /**
     * Save a booking request for a tour package (a guest gets an account) and notify every admin.
     * The request stays pending until the team confirms it, and shows in the traveler's dashboard.
     * Prices are taken from the package, never from the form.
     */
    public function store(StoreBookingRequest $request, TourPackage $tourPackage): RedirectResponse
    {
        $details = $request->safe()->except(['website', 'password']);
        $traveler = $request->traveler();

        $booking = Booking::create([
            ...$details,
            'tour_package_id' => $tourPackage->id,
            'package_title' => $tourPackage->title,
            'user_id' => $traveler->id,
            'unit_price' => $tourPackage->price,
            'child_unit_price' => $tourPackage->child_price,
            'estimated_total' => $tourPackage->priceFor($details['adults'], $details['children']),
            'ip_address' => $request->ip(),
        ]);

        Notification::send(User::query()->admins()->get(), new BookingRequested($booking));
        $booking->notifyTraveler(new BookingPlaced($booking));

        Inertia::flash('success', "Booking request {$booking->reference} was sent. Our team will contact you to confirm it.");

        return to_route('user.bookings.show', $booking);
    }
}
