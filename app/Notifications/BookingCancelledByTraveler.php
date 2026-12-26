<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells admins that a traveler cancelled their own booking request.
 * Shown in the admin panel's notification bell.
 */
class BookingCancelledByTraveler extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data stored with the notification. `title`, `body` and `url` are what the panel displays.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $booking = $this->booking;

        return [
            'kind' => 'booking',
            'booking_id' => $booking->id,
            'title' => "{$booking->name} cancelled booking request {$booking->reference}",
            'body' => sprintf('%s · %s', $booking->package_title, $booking->travel_date->format('j M Y')),
            'sender' => $booking->name,
            'url' => route('admin.bookings.show', $booking, absolute: false),
        ];
    }
}
