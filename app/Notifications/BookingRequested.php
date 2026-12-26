<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells admins that someone asked to book a tour package.
 * Stored in the database and shown in the admin panel's notification bell.
 */
class BookingRequested extends Notification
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
        return ['database', 'mail'];
    }

    /**
     * The request with everything needed to call the traveler; replying writes to them.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;
        // Typed by a visitor: without these characters it cannot become a link in the email.
        $name = str_replace(['[', ']', '<', '>'], '', $booking->name);

        return (new MailMessage)
            ->subject("New booking request {$booking->reference}: {$booking->package_title}")
            ->replyTo($booking->email, $name)
            ->greeting('New booking request')
            ->line("**{$name}** asked to book **{$booking->package_title}**.")
            ->line("Phone: {$booking->phone}")
            ->line("Email: {$booking->email}")
            ->line('Travel date: '.$booking->travel_date->format('l, j F Y'))
            ->line("Travelers: {$booking->adults} adults, {$booking->children} children, {$booking->infants} infants")
            ->line('Estimated total: BDT '.number_format($booking->estimated_total))
            ->action('Open the request', route('admin.bookings.show', $booking))
            ->line('Contact the traveler, then confirm or cancel the request in the admin panel.');
    }

    /**
     * Data stored with the notification. `title`, `body` and `url` are what the panel displays.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $booking = $this->booking;
        $travelers = $booking->travelerCount();

        return [
            'kind' => 'booking',
            'booking_id' => $booking->id,
            'title' => "New booking request from {$booking->name}",
            'body' => sprintf(
                '%s · %s · %d %s',
                $booking->package_title,
                $booking->travel_date->format('j M Y'),
                $travelers,
                str('traveler')->plural($travelers),
            ),
            'sender' => $booking->name,
            'url' => route('admin.bookings.show', $booking, absolute: false),
        ];
    }
}
