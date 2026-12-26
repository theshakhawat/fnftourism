<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    /**
     * The Inertia page with the form.
     */
    protected string $page = 'Admin/ChangePassword';

    /**
     * Route of the form, opened again after saving.
     */
    protected string $editRoute = 'admin.password.edit';

    /**
     * Show the change-password form.
     */
    public function edit(): Response
    {
        return Inertia::render($this->page);
    }

    /**
     * Replace the user's password after checking the current one.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        Inertia::flash('success', 'Your password has been changed.');

        return to_route($this->editRoute);
    }
}
