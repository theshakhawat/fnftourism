<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Admin\PasswordController as AdminPasswordController;

/**
 * The traveler's own password. Works like the admin's; only the page and its route differ.
 */
class PasswordController extends AdminPasswordController
{
    protected string $page = 'User/ChangePassword';

    protected string $editRoute = 'user.password.edit';
}
