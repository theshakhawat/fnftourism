<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Admin\ProfileController as AdminProfileController;

/**
 * The traveler's own profile. Works like the admin's; only the page and its route differ.
 */
class ProfileController extends AdminProfileController
{
    protected string $page = 'User/Profile';

    protected string $editRoute = 'user.profile.edit';
}
