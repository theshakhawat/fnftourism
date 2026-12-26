<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the traveler their booking was confirmed or cancelled, in their panel and by email.
 */
class BookingStatusChanged extends TravelerUpdate
{
    public function __construct(public Booking $booking) {}

    protected function isEmailed(): bool
    {
        return true;
    }

    private function isConfirmed(): bool
    {
        return $this->booking->status === BookingStatus::Confirmed;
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
            'status' => $booking->status->value,
            'title' => $this->isConfirmed()
                ? "Booking {$booking->reference} is confirmed"
                : "Booking {$booking->reference} was cancelled",
            'body' => sprintf('%s · %s', $booking->package_title, $booking->travel_date->format('j M Y')),
            'url' => route('user.bookings.show', $booking, absolute: false),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $booking = $this->booking;
        $details = [
            'Booking reference' => $booking->reference,
            'Package' => $booking->package_title,
            'Travel date' => $booking->travel_date->format('l, j F Y'),
            'Travelers' => collect([
                self::countOf($booking->adults, 'adult'),
                self::countOf($booking->children, 'child', 'children'),
                self::countOf($booking->infants, 'infant'),
            ])->filter()->implode(', '),
            'Total' => self::money($booking->estimated_total),
            'Payment' => $booking->isPaid() ? 'Paid' : 'Not paid yet',
        ];

        if ($this->isConfirmed()) {
            return $this->travelerMail($notifiable, "Your booking {$booking->reference} is confirmed", [
                'status' => 'Confirmed',
                'tone' => 'success',
                'heading' => 'Your booking is confirmed',
                'intro' => ["Good news! Your booking for **{$booking->package_title}** is confirmed. Here are the details:"],
                'details' => $details,
                'action_text' => 'View my booking',
                'action_url' => $booking->paymentPageUrl(),
                'outro' => ['Our team will contact you with the trip plan before your travel date. Please keep your booking reference handy.'],
            ]);
        }

        return $this->travelerMail($notifiable, "Your booking {$booking->reference} was cancelled", [
            'status' => 'Cancelled',
            'tone' => 'error',
            'heading' => 'Your booking was cancelled',
            'intro' => ["Your booking for **{$booking->package_title}** was cancelled."],
            'details' => $details,
            'action_text' => 'View my booking',
            'action_url' => $booking->paymentPageUrl(),
            'outro' => ['If you did not expect this or have already paid, please reply to this email or call us and we will help you.'],
        ]);
    }

    private static function countOf(int $count, string $singular, ?string $plural = null): ?string
    {
        if ($count < 1) {
            return null;
        }

        return $count.' '.($count === 1 ? $singular : ($plural ?? $singular.'s'));
    }
}
