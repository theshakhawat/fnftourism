<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as Notifier;
use Throwable;

/**
 * Sends notifications after the response, so a slow or broken mail server
 * never holds up a booking, a payment or an admin's change.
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
     * Tell every admin, in the panel's notification bell.
     */
    public function notifyAdmins(Notification $notification): void
    {
        defer(fn () => self::deliverNotification(User::query()->admins()->get(), $notification));
    }

    /**
     * @param  iterable<int, User>  $notifiables
     */
    private static function deliverNotification(iterable $notifiables, Notification $notification): void
    {
        try {
            Notifier::send($notifiables, $notification);
        } catch (Throwable $exception) {
            Log::warning('A notification could not be sent', [
                'notification' => $notification::class,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
