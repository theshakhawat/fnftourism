<?php

namespace App\Notifications;

use App\Models\VisaApplication;
use App\Notifications\Concerns\CleansVisitorText;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells admins that a traveler applied for a visa from a visa page.
 * Shown in the admin panel's notification bell and emailed.
 */
class VisaApplicationReceived extends Notification
{
    use CleansVisitorText, Queueable;

    public function __construct(public VisaApplication $visaApplication) {}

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
     * Who applied and how to reach them. The documents stay in the admin panel.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->visaApplication;
        $name = self::plain($application->name);

        return (new MailMessage)
            ->subject("New visa application {$application->reference}: {$application->visa_name}")
            ->replyTo($application->email, $name)
            ->greeting('New visa application')
            ->line("**{$name}** applied for **{$application->visa_name}**.")
            ->line("Phone: {$application->phone}")
            ->line("Email: {$application->email}")
            ->lineIf($application->travel_date !== null, 'Planned travel date: '.$application->travel_date?->format('l, j F Y'))
            ->line("Travelers: {$application->travelers}")
            ->line('Documents uploaded: '.$application->documents()->count())
            ->line('Total fee: BDT '.number_format($application->total_amount))
            ->action('Open the application', route('admin.visa-applications.show', $application))
            ->line('Check the documents in the admin panel, then contact the traveler.');
    }

    /**
     * Data stored with the notification. `title`, `body` and `url` are what the panel displays.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $application = $this->visaApplication;
        $files = $application->documents()->count();

        return [
            'kind' => 'visa_application',
            'visa_application_id' => $application->id,
            'title' => "New visa application from {$application->name}",
            'body' => sprintf('%s · %d %s · %d %s', $application->visa_name, $application->travelers, str('traveler')->plural($application->travelers), $files, str('document')->plural($files)),
            'sender' => $application->name,
            'url' => route('admin.visa-applications.show', $application, absolute: false),
        ];
    }
}
