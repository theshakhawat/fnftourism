<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifier;
use Throwable;

/**
 * Sends notifications after the response, so a slow or broken mail server
 * never holds up a booking or an admin's change.
 *
 * Used by models with a `user` relation: the traveler they belong to.
 */
trait NotifiesPeople
{
    /**
     * Tell the traveler this record belongs to, if they still have an account.
     */
    public function notifyTraveler(Notification $notification): void
    {
        $traveler = $this->user;

        if ($traveler === null) {
            return;
        }

        defer(fn () => self::deliverNotification([$traveler], $notification));
    }

    /**
     * Tell every admin.
     */
    public function notifyAdmins(Notification $notification): void
    {
        defer(fn () => self::deliverNotification(User::query()->admins()->get(), $notification));
    }

    /**
     * Each person is sent to on their own, so one address that fails does not stop the others.
     *
     * @param  iterable<int, User>  $notifiables
     */
    private static function deliverNotification(iterable $notifiables, Notification $notification): void
    {
        foreach ($notifiables as $notifiable) {
            try {
                Notifier::send($notifiable, $notification);
            } catch (Throwable $exception) {
                Log::warning('A notification could not be sent', [
                    'notification' => $notification::class,
                    'user_id' => $notifiable->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
