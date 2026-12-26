<?php

namespace App\Notifications;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A notification for the traveler about their booking, visa application or payment.
 * Stored for the bell in their panel and, when it matters, emailed with the shared template.
 */
abstract class TravelerUpdate extends Notification
{
    use Queueable;

    /**
     * Whether this update is also emailed.
     */
    abstract protected function isEmailed(): bool;

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->isEmailed() ? ['database', 'mail'] : ['database'];
    }

    /**
     * The site's name as the admin set it.
     */
    protected function siteName(): string
    {
        return rescue(fn () => (string) Setting::branding()['name'], (string) config('site.name', config('app.name')), false);
    }

    /**
     * Build an email from the shared traveler template.
     *
     * @param  array{status: string, tone: 'success'|'info'|'error', heading: string, intro: array<int, string>, details?: array<string, string|int>, action_text?: string, action_url?: string, outro?: array<int, string>}  $content
     */
    protected function travelerMail(User $traveler, string $subject, array $content): MailMessage
    {
        return (new MailMessage)
            ->subject($subject)
            ->markdown('mail.traveler-update', [
                'status' => $content['status'],
                'tone' => $content['tone'],
                'heading' => $content['heading'],
                'name' => $traveler->name,
                'intro' => $content['intro'],
                'details' => $content['details'] ?? [],
                'actionText' => $content['action_text'] ?? null,
                'actionUrl' => $content['action_url'] ?? null,
                'outro' => $content['outro'] ?? [],
                'site' => $this->siteName(),
            ]);
    }

    /**
     * "3 travelers", "1 traveler".
     */
    protected static function travelers(int $count): string
    {
        return $count.' '.str('traveler')->plural($count);
    }

    /**
     * An amount in taka, e.g. "BDT 12,500".
     */
    protected static function money(int|float $amount): string
    {
        return 'BDT '.number_format($amount);
    }
}
