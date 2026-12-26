<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use App\Notifications\Concerns\CleansVisitorText;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells admins that someone sent a message from the contact page or asked about a tour.
 * Shown in the admin panel's notification bell and emailed.
 */
class ContactMessageReceived extends Notification
{
    use CleansVisitorText, Queueable;

    public function __construct(public ContactMessage $contactMessage) {}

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
     * The whole message; replying writes to the visitor.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->contactMessage;
        $name = self::plain($message->name);

        return (new MailMessage)
            ->subject("New message: {$message->subject->label()}")
            ->replyTo($message->email, $name)
            ->greeting('New message')
            ->line("**{$name}** sent a message about **{$message->subject->label()}**.")
            ->lineIf(filled($message->phone), "Phone: {$message->phone}")
            ->line("Email: {$message->email}")
            ->line('Message: '.self::plain($message->message))
            ->action('Open the message', route('admin.contacts.show', $message))
            ->line('Reply to this email to answer the visitor.');
    }

    /**
     * Data stored with the notification. `title`, `body` and `url` are what the panel displays.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $message = $this->contactMessage;

        return [
            'kind' => 'contact_message',
            'contact_message_id' => $message->id,
            'title' => "New message from {$message->name}",
            'body' => $message->subject->label().' · '.str($message->message)->squish()->limit(90),
            'sender' => $message->name,
            'url' => route('admin.contacts.show', $message, absolute: false),
        ];
    }
}
