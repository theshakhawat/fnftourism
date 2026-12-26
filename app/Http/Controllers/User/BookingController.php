<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    /**
     * The traveler's tour bookings, newest first.
     */
    public function index(Request $request): Response
    {
        $bookings = $request->user()->bookings()
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->through(fn (Booking $booking) => self::present($booking));

        return Inertia::render('User/Bookings', ['bookings' => $bookings]);
    }

    /**
     * One booking with its details and status.
     */
    public function show(Request $request, Booking $booking): Response
    {
        $this->ensureOwnedBy($request, $booking);
        $booking->load('tourPackage');

        return Inertia::render('User/BookingDetails', [
            'booking' => [
                'reference' => $booking->reference,
                'package' => $booking->package_title,
                'package_url' => $booking->tourPackage ? route('packages.show', $booking->tourPackage, absolute: false) : null,
                'travel_date' => $booking->travel_date->format('l, j F Y'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'infants' => $booking->infants,
                'unit_price' => $booking->unit_price,
                'child_unit_price' => $booking->child_unit_price,
                'total' => $booking->estimated_total,
                'note' => $booking->note,
                'status' => $booking->status->value,
                'status_label' => $booking->status->label(),
                'can_cancel' => $booking->isOpen(),
                'booked_at' => $booking->created_at->format('j M Y, g:i A'),
            ],
        ]);
    }

    /**
     * Cancel a request the team has not confirmed yet.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->ensureOwnedBy($request, $booking);

        if ($booking->cancelByTraveler()) {
            Inertia::flash('success', "Booking request {$booking->reference} was cancelled.");
        } else {
            Inertia::flash('error', 'This booking can no longer be cancelled here. Please contact us.');
        }

        return to_route('user.bookings.show', $booking);
    }

    /**
     * A booking as listed in the traveler's panel.
     *
     * @return array{reference: string, package: string, travel_date: string, travelers: int, total: int, status: string, status_label: string}
     */
    public static function present(Booking $booking): array
    {
        return [
            'reference' => $booking->reference,
            'package' => $booking->package_title,
            'travel_date' => $booking->travel_date->format('j M Y'),
            'travelers' => $booking->travelerCount(),
            'total' => $booking->estimated_total,
            'status' => $booking->status->value,
            'status_label' => $booking->status->label(),
        ];
    }

    /**
     * Travelers only see their own bookings.
     */
    private function ensureOwnedBy(Request $request, Booking $booking): void
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
    }
}
