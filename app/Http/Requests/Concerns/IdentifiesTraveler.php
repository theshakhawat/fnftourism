<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use App\Rules\BangladeshiPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * For forms that need a traveler account (booking a tour, applying for a visa).
 * Signed-in travelers use their own account; guests get one made from the name,
 * email, phone and password they type and are signed in, unless the email already has an account.
 */
trait IdentifiesTraveler
{
    /**
     * Rules for the traveler's name, email and phone, and a guest's new password.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function travelerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:255',
                ...($this->user() === null ? [Rule::unique(User::class, 'email')] : []),
            ],
            'phone' => ['required', 'string', new BangladeshiPhone],
            ...($this->user() === null ? ['password' => ['required', 'string', Password::defaults()]] : []),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function travelerMessages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Please log in to continue.',
            'password.required' => 'Choose a password for your account.',
        ];
    }

    /**
     * Admins cannot book or apply for themselves.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()?->isAdmin()) {
                    $validator->errors()->add('account', 'You are signed in as an admin. Log in with a traveler account to continue.');
                }
            },
        ];
    }

    /**
     * Send a guest who logs in from the form back to the page they were on.
     */
    protected function rememberPageForLogin(): void
    {
        if ($this->user() === null && $this->hasSession()) {
            $this->session()->put('url.intended', url()->previous());
        }
    }

    /**
     * The signed-in traveler, or a new account for the guest, signed in straight away.
     */
    public function traveler(): User
    {
        if ($this->user() !== null) {
            return $this->user();
        }

        $user = User::create([
            'name' => $this->validated('name'),
            'email' => $this->validated('email'),
            'phone' => $this->validated('phone'),
            'password' => $this->validated('password'),
        ]);

        Auth::login($user);
        $this->session()->regenerate();

        return $user;
    }
}
