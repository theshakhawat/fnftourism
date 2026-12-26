<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the traveler their booking request reached us and is not confirmed yet, in their panel and by email.
 */
class BookingPlaced extends TravelerUpdate
{
    public function __construct(public Booking $booking) {}

    protected function isEmailed(): bool
    {
        return true;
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
            'title' => "Booking request {$booking->reference} received",
            'body' => sprintf(
                '%s · %s · %s. %s',
                $booking->package_title,
                $booking->travel_date->format('j M Y'),
                self::travelers($booking->travelerCount()),
                'Our team will contact you to confirm it.',
            ),
            'url' => route('user.bookings.show', $booking, absolute: false),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $booking = $this->booking;

        return $this->travelerMail($notifiable, "We received your booking request {$booking->reference}", [
            'status' => 'Pending',
            'tone' => 'info',
            'heading' => 'We received your booking request',
            'intro' => ["Thank you for your request for **{$booking->package_title}**. It is not confirmed yet: our team will check availability and contact you."],
            'details' => [
                'Request reference' => $booking->reference,
                'Package' => $booking->package_title,
                'Travel date' => $booking->travel_date->format('l, j F Y'),
                'Travelers' => self::travelers($booking->travelerCount()),
                'Phone' => $booking->phone,
                'Estimated total' => self::money($booking->estimated_total),
            ],
            'action_text' => 'View my request',
            'action_url' => route('user.bookings.show', $booking),
            'outro' => ['No payment is needed now. If the phone number above is wrong, reply to this email so we can reach you.'],
        ]);
    }
}
