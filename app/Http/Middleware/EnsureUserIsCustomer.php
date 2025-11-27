<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Enums\RolesEnum;

class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            // Store the intended URL so user can be redirected back after login
            $request->session()->put('url.intended', $request->fullUrl());
            
            // If accessing orders routes, redirect to home with login modal trigger
            // Note: Checkout routes are now accessible to guests, they only need auth when placing order
            if ($request->routeIs('orders.*')) {
                return redirect()->route('index', [
                    'show_login' => '1',
                    'redirect' => $request->url()
                ])->with('error', 'Please login to view your orders.');
            }
            
            return redirect()->route('login')->with('error', 'Please login as customer to continue.');
        }

        if (!auth()->user()->hasRole(RolesEnum::CUSTOMER->value)) {
            return redirect()->route('login')->with('error', 'Please login as customer to continue.');
        }

        return $next($request);
    }
}
