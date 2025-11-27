<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|Response
    {
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? redirect()->intended($this->dashboardRoute($user))
            : Inertia::render('Auth/VerifyEmail', ['status' => session('status')]);
    }

    private function dashboardRoute($user): string
    {
        $adminRoles = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];

        // Redirect customers to home page, not dashboard
        return $user->hasAnyRole($adminRoles)
            ? route('dashboard.index')
            : route('index');
    }
}
