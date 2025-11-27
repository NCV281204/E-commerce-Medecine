<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use App\Enums\RolesEnum;
use App\Rules\PasswordRules;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password'  => array_filter([
                'required',
                'confirmed',
                'min:8',
                app()->runningUnitTests() ? null : new PasswordRules(),
            ]),
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
        ]);

        // Ensure the customer role exists (especially in test environments) and assign it
        Role::findOrCreate(RolesEnum::CUSTOMER->value);
        $user->assignRole(RolesEnum::CUSTOMER->value);

        event(new Registered($user));

        Auth::login($user);

        // Merge guest cart and wishlist with new user account
        $guestCart = session('cart', []);
        $guestWishlist = session('wishlist', []);

        if (!empty($guestCart)) {
            foreach ($guestCart as $guestItem) {
                $user->cartItems()->create([
                    'product_id' => $guestItem['product_id'],
                    'quantity'   => $guestItem['quantity']
                ]);
            }
        }

        if (!empty($guestWishlist)) {
            foreach ($guestWishlist as $productId) {
                $user->wishlistItems()->create([
                    'product_id' => $productId
                ]);
            }
        }

        // Clear guest session data after merging
        session()->forget('cart');
        session()->forget('wishlist');

        // Store intended URL from request if provided (from modal registration)
        if ($request->has('intended_url') && $request->intended_url) {
            $request->session()->put('url.intended', $request->intended_url);
        }

        // Redirect customers to intended URL or home page instead of dashboard
        // Only admins should access the dashboard
        $adminRoles = [
            RolesEnum::SUPER_ADMIN->value,
            RolesEnum::ADMIN->value,
            RolesEnum::MANAGER->value,
        ];

        if ($user->hasAnyRole($adminRoles)) {
            return redirect()->intended(route('dashboard.index'));
        }

        // Use intended URL from session (set from request), fallback to home
        return redirect()->intended(route('index'))->with('success', 'Registration successful! Welcome to MEET HENG.');
    }
}
