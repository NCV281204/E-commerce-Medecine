<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class SettingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Share settings with all Inertia views
        if (class_exists(Inertia::class)) {
            Inertia::share('siteSettings', function () {
                $siteLogo   = Setting::get('site_logo');
                $logoUrl    = null;

                if ($siteLogo) {
                    // Ensure logo URL is properly formatted
                    if (filter_var($siteLogo, FILTER_VALIDATE_URL)) {
                        $logoUrl = $siteLogo;
                    } else {
                        // Handle storage path format
                        $logoUrl = Storage::disk('public')->exists($siteLogo)
                            ? Storage::url($siteLogo)
                            : '/images/logo.png'; // Fallback
                    }
                } else {
                    $logoUrl = '/images/logo.png'; // Default logo
                }

                // Get site name and replace "Laravel" with "MEET HENG" if needed
                $siteNameValue = Setting::get('site_name', config('app.name', 'MEET HENG'));
                if ($siteNameValue === 'Laravel') {
                    $siteNameValue = 'MEET HENG';
                    // Update the database value
                    Setting::set('site_name', 'MEET HENG');
                }

                return [
                    'logoUrl'       => $logoUrl,
                    'siteName'      => $siteNameValue,
                    'companyInfo'   => [
                        'name'          => Setting::get('company_name', 'MEET HENG'),
                        'address'       => Setting::get('company_address', '123 Medecine Street, Innovation City'),
                        'state'         => Setting::get('company_state', 'State 12345'),
                        'country'       => Setting::get('company_country', 'Country'),
                        'fullAddress'   => Setting::get('company_address', '123 Tech Street, Innovation City') . ', ' .
                                           Setting::get('company_state', 'State 12345') . ', ' .
                                           Setting::get('company_country', 'Country'),
                        'phone'         => Setting::get('company_phone', '+855 17 999 282'),
                        'phoneSecondary'=> Setting::get('company_phone_secondary', '+855 017 999 271'),
                        'email'         => Setting::get('company_email', 'info@meetheng.com'),
                        'emailSupport'  => Setting::get('company_email_support', 'support@meetheng.com'),
                        'hours'         => Setting::get('company_hours', 'Monday - Friday: 9:00 AM - 6:00 PM; Saturday: 10:00 AM - 4:00 PM; Sunday: Closed'),
                        'social'        => [
                            'facebook'      => Setting::get('company_facebook', 'https://www.facebook.com/meethengcambodia'),
                            'instagram'     => Setting::get('company_instagram', 'https://www.instagram.com/'),
                            'twitter'       => Setting::get('company_twitter', 'https://twitter.com/'),
                            'youtube'       => Setting::get('company_youtube', 'https://www.youtube.com/'),
                            'tiktok'        => Setting::get('company_tiktok', 'https://www.tiktok.com/'),
                            'telegram'      => Setting::get('company_telegram', 'https://t.me/'),
                        ]
                    ]
                ];
            });
        }
    }
}
