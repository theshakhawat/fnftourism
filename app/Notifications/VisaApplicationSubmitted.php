<?php

namespace App\Notifications;

use App\Models\VisaApplication;

/**
 * Tells the traveler their visa application reached us. Shown in their panel only.
 */
class VisaApplicationSubmitted extends TravelerUpdate
{
    public function __construct(public VisaApplication $visaApplication) {}

    protected function isEmailed(): bool
    {
        return false;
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
            'title' => "Visa application {$application->reference} received",
            'body' => sprintf(
                '%s · %s. %s',
                $application->visa_name,
                self::travelers($application->travelers),
                $application->isPaid() ? 'Our visa team will check your documents.' : 'Pay the fee to start processing.',
            ),
            'url' => route('user.visa-applications.show', $application, absolute: false),
        ];
    }
}
