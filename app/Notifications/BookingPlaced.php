<?php

namespace App\Notifications;

use App\Models\Booking;

/**
 * Tells the traveler their booking request reached us. Shown in their panel only.
 */
class BookingPlaced extends TravelerUpdate
{
    public function __construct(public Booking $booking) {}

    protected function isEmailed(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $booking = $this->booking;

        return [
            'kind' => 'booking',
            'booking_id' => $booking->id,
            'title' => "Booking {$booking->reference} received",
            'body' => sprintf(
                '%s · %s · %s. %s',
                $booking->package_title,
                $booking->travel_date->format('j M Y'),
                self::travelers($booking->travelerCount()),
                $booking->isPaid() ? 'We will confirm it soon.' : 'Pay to confirm your seats.',
            ),
            'url' => route('user.bookings.show', $booking, absolute: false),
        ];
    }
}
