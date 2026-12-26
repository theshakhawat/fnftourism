<?php

namespace App\Notifications;

use App\Enums\VisaApplicationStatus;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the traveler their visa application is being processed, was approved or was rejected,
 * in their panel and by email.
 */
class VisaApplicationStatusChanged extends TravelerUpdate
{
    public function __construct(public VisaApplication $visaApplication) {}

    protected function isEmailed(): bool
    {
        return true;
    }

    /**
     * Statuses the traveler is told about.
     *
     * @return array<int, VisaApplicationStatus>
     */
    public static function announcedStatuses(): array
    {
        return [VisaApplicationStatus::Processing, VisaApplicationStatus::Approved, VisaApplicationStatus::Rejected];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $application = $this->visaApplication;

        return [
            'kind' => 'visa_application',
            'visa_application_id' => $application->id,
            'status' => $application->status->value,
            'title' => match ($application->status) {
                VisaApplicationStatus::Processing => "Visa processing started for {$application->reference}",
                VisaApplicationStatus::Approved => "Your {$application->visa_name} visa is approved",
                VisaApplicationStatus::Rejected => "Visa application {$application->reference} was not approved",
                default => "Visa application {$application->reference} was updated",
            },
            'body' => sprintf('%s · %s', $application->visa_name, self::travelers($application->travelers)),
            'url' => route('user.visa-applications.show', $application, absolute: false),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $application = $this->visaApplication;
        $visa = $application->visa_name;
        $names = $application->applicants()->orderBy('position')->pluck('name');

        $details = array_filter([
            'Application reference' => $application->reference,
            'Visa' => $visa,
            'Planned travel date' => $application->travel_date?->format('l, j F Y'),
            'Number of travelers' => self::travelers($application->travelers),
            'Travelers' => $names->isNotEmpty() ? $names->implode(', ') : $application->name,
            'Fee' => self::money($application->total_amount),
            'Payment' => $application->isPaid() ? 'Paid' : 'Not paid yet',
        ], fn ($value) => filled($value));

        $common = [
            'details' => $details,
            'action_text' => 'View my application',
            'action_url' => $application->paymentPageUrl(),
        ];

        return match ($application->status) {
            VisaApplicationStatus::Approved => $this->travelerMail($notifiable, "Your {$visa} visa is approved", [
                ...$common,
                'status' => 'Approved',
                'tone' => 'success',
                'heading' => 'Your visa is approved',
                'intro' => ["Congratulations! The **{$visa}** visa for your application is approved."],
                'outro' => ['Our visa team will contact you about collecting your passport and visa. Have a wonderful trip!'],
            ]),
            VisaApplicationStatus::Rejected => $this->travelerMail($notifiable, "Update on your visa application {$application->reference}", [
                ...$common,
                'status' => 'Not approved',
                'tone' => 'error',
                'heading' => 'Your visa was not approved',
                'intro' => ["We are sorry: the **{$visa}** visa for your application was not approved this time."],
                'outro' => ['Our visa team will call you to explain the reason and the next steps. You can also reply to this email.'],
            ]),
            default => $this->travelerMail($notifiable, "Visa processing started for {$application->reference}", [
                ...$common,
                'status' => 'Processing',
                'tone' => 'info',
                'heading' => 'Your visa processing has started',
                'intro' => ["Our visa team has started working on your **{$visa}** application. Here is what we are processing:"],
                'outro' => ['We will email you as soon as there is a decision. If we need anything else from you, we will call you.'],
            ]),
        };
    }
}
