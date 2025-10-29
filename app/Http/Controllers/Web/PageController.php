<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Inertia\Inertia;

class PageController extends Controller
{
    /**
     * Helper to get a setting value or return default.
     */
    private function getSettingValue($key, $default = null)
    {
        $setting = Setting::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Show the about us page.
     *
     * @return \Inertia\Response
     */
    public function about()
    {
        // Images
        $aboutUsImage       = $this->getSettingValue('about_us_image', '/storage/settings/about-us.jpg');
        $teamCeoImage       = $this->getSettingValue('team_ceo_image', '/storage/settings/team-ceo.jpg');
        $teamCtoImage       = $this->getSettingValue('team_cto_image', '/storage/settings/team-cto.jpg');
        $teamMarketingImage = $this->getSettingValue('team_marketing_image', '/storage/settings/team-marketing.jpg');
        $teamSupportImage   = $this->getSettingValue('team_support_image', '/storage/settings/team-support.jpg');

        // Names
        $teamCeoName        = $this->getSettingValue('team_ceo_name', 'Heng Vicheth');
        $teamCtoName        = $this->getSettingValue('team_cto_name', 'Chrung Kimchheang');
        $teamMarketingName  = $this->getSettingValue('team_marketing_name', 'Leang Seda');
        $teamSupportName    = $this->getSettingValue('team_support_name', 'Meang Sreyleap');

        // Positions
        $teamCeoPosition        = $this->getSettingValue('team_ceo_position', 'Managing Director');
        $teamCtoPosition        = $this->getSettingValue('team_cto_position', 'HR');
        $teamMarketingPosition  = $this->getSettingValue('team_marketing_position', 'Marketing Managers');
        $teamSupportPosition    = $this->getSettingValue('team_support_position', 'Sales Managers');

        return Inertia::render('Web/AboutUs', [
            'aboutUsImage'  => $aboutUsImage,
            'teamImages'    => [
                'ceo'       => $teamCeoImage,
                'cto'       => $teamCtoImage,
                'marketing' => $teamMarketingImage,
                'support'   => $teamSupportImage,
            ],
            'teamNames'     => [
                'ceo'       => $teamCeoName,
                'cto'       => $teamCtoName,
                'marketing' => $teamMarketingName,
                'support'   => $teamSupportName,
            ],
            'teamPositions' => [
                'ceo'       => $teamCeoPosition,
                'cto'       => $teamCtoPosition,
                'marketing' => $teamMarketingPosition,
                'support'   => $teamSupportPosition,
            ],
        ]);
    }

    /**
     * Show the contact page.
     *
     * @return \Inertia\Response
     */
    public function contact()
    {
        return Inertia::render('Web/Contact', [
            'companyInfo' => [
                'name'           => $this->getSettingValue('company_name', 'Meet Heng'),
                'address'        => $this->getSettingValue('company_address', '123 Street, Innovation City'),
                'state'          => $this->getSettingValue('company_state', 'State 12345'),
                'country'        => $this->getSettingValue('company_country', 'Country'),
                'phone'          => $this->getSettingValue('company_phone', '+855 12 999 282'),
                'phoneSecondary' => $this->getSettingValue('company_phone_secondary', '+855 17 999 281'),
                'email'          => $this->getSettingValue('company_email', 'info@meetheng.com'),
                'emailSupport'   => $this->getSettingValue('company_email_support', 'support@meetheng.com'),
                'hours'          => $this->getSettingValue('company_hours', 'Monday - Friday: 9:00 AM - 6:00 PM; Saturday: 10:00 AM - 4:00 PM; Sunday: Closed'),
                'social' => [
                    'facebook'  => $this->getSettingValue('company_facebook', 'https://www.facebook.com/'),
                    'instagram' => $this->getSettingValue('company_instagram', 'https://www.instagram.com/'),
                    'twitter'   => $this->getSettingValue('company_twitter', 'https://twitter.com/'),
                    'youtube'   => $this->getSettingValue('company_youtube', 'https://www.youtube.com/'),
                ],
            ],
        ]);
    }

    /**
     * Show the terms page.
     *
     * @return \Inertia\Response
     */
    public function terms()
    {
        $companyAddress = $this->getSettingValue('company_address', '34 Street, Khan MeanChey, Phnom Penh');
        $companyState   = $this->getSettingValue('company_state', 'State 12345');
        $companyCountry = $this->getSettingValue('company_country', 'Phnom Penh');

        return Inertia::render('Web/Terms', [
            'companyInfo' => [
                'name'           => $this->getSettingValue('company_name', 'Meet Heng'),
                'address'        => $companyAddress,
                'state'          => $companyState,
                'country'        => $companyCountry,
                'fullAddress'    => "$companyAddress, $companyState, $companyCountry",
                'phone'          => $this->getSettingValue('company_phone', '+855 17 999 282'),
                'email'          => $this->getSettingValue('company_email', 'info@meetheng.com'),
                'termsUpdatedAt' => $this->getSettingValue('terms_updated_at', '2025-10-11'),
            ]
        ]);
    }
}
