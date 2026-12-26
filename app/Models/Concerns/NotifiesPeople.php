<?php

namespace App\Models\Concerns;

use Illuminate\Notifications\Notification;

/**
 * Tells the traveler as well as the admins about a record, after the response.
 *
 * Used by models with a `user` relation: the traveler they belong to.
 */
trait NotifiesPeople
{
    use NotifiesAdmins;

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
}
