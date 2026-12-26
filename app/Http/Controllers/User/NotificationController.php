<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;

/**
 * The traveler's notifications: bookings and visa applications.
 * Works like the admin's; only the page and its route differ.
 */
class NotificationController extends AdminNotificationController
{
    protected string $page = 'User/Notifications';

    protected string $indexRoute = 'user.notifications.index';
}
