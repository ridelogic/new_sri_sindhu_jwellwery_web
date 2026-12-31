<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class WebsiteSettingsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => [
                'id' => 1,
                'name' => 'Super Admin',
                'email' => 'srisindhu@gmail.com',
            ],
        ];
    }

    protected function validSettings(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'Sri Sindhu Nagaimaligai',
            'company_description' => 'A trusted gold savings and jewellery brand.',
            'footer_description' => 'Save smart, shine bright.',
            'primary_mobile' => '+91 98765 43210',
            'secondary_mobile' => '+91 91234 56789',
            'whatsapp_number' => '+91 98765 43210',
            'email' => 'contact@sindhujewellery.test',
            'office_address' => '123 Main Street, Chennai',
            'maps_url' => 'https://maps.google.com/?q=Chennai',
            'facebook_url' => 'https://facebook.com/sindhujewellery',
            'instagram_url' => 'https://instagram.com/sindhujewellery',
            'youtube_url' => 'https://youtube.com/@sindhujewellery',
            'linkedin_url' => 'https://linkedin.com/company/sindhujewellery',
            'playstore_url' => 'https://play.google.com/store/apps/details?id=com.sindhu',
            'appstore_url' => 'https://apps.apple.com/app/sindhu/id123456',
        ], $overrides);
    }

    public function test_guest_is_redirected_from_website_settings_page(): void
    {
        $response = $this->get('/admin/website-settings');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_view_settings_page(): void
    {
        $response = $this->withSession($this->adminSession())->get('/admin/website-settings');

        $response->assertStatus(200);
        $response->assertSee('Website Settings');
    }

    public function test_admin_can_save_all_settings_sections(): void
    {
        $response = $this->withSession($this->adminSession())
            ->put('/admin/website-settings', $this->validSettings());

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('siteinfo', [
            'id' => 1,
            'company_name' => 'Sri Sindhu Nagaimaligai',
            'email' => 'contact@sindhujewellery.test',
            'playstore_url' => 'https://play.google.com/store/apps/details?id=com.sindhu',
        ]);
    }

    public function test_invalid_email_url_and_phone_are_rejected(): void
    {
        $response = $this->withSession($this->adminSession())->put('/admin/website-settings', $this->validSettings([
            'email' => 'not-an-email',
            'maps_url' => 'not-a-url',
            'primary_mobile' => 'abc',
        ]));

        $response->assertSessionHasErrors(['email', 'maps_url', 'primary_mobile']);
        $this->assertDatabaseMissing('siteinfo', ['email' => 'not-an-email']);
    }

    public function test_updating_settings_is_immediately_reflected_on_homepage(): void
    {
        // Nothing configured yet: contact/footer extras hidden gracefully.
        $before = $this->get('/');
        $before->assertStatus(200);
        $before->assertDontSee('WhatsApp', false);
        $before->assertDontSee('Get it on Google Play');

        // Admin saves settings...
        $this->withSession($this->adminSession())->put('/admin/website-settings', $this->validSettings());

        // ...and the very next homepage request reflects them, with no extra steps.
        $after = $this->get('/');
        $after->assertStatus(200);
        $after->assertSee('Sri Sindhu Nagaimaligai');
        $after->assertSee('contact@sindhujewellery.test');
        $after->assertSee('WhatsApp');
        $after->assertSee('Get it on Google Play');
        $after->assertDontSee('Download on the App Store');
        $after->assertSee('Facebook');
    }

    public function test_empty_settings_hide_elements_gracefully(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            // No contact/social/app fields set at all.
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('WhatsApp', false);
        $response->assertDontSee('Get it on Google Play');
        $response->assertDontSee('id="contact"', false);
    }

    public function test_mobile_gold_rate_api_is_unaffected_by_new_settings_columns(): void
    {
        SiteInfo::create($this->validSettings([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_selling_price' => 13200,
            'silver_selling_price' => 240,
        ]));

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 1,
            'data' => [
                'gold_rate' => '13150.00',
                'silver_rate' => '235.00',
                // Selling price always mirrors its corresponding rate now —
                // not the independent DB column (13200/240 stored on the row).
                'gold_selling_price' => '13150.00',
                'silver_selling_price' => '235.00',
            ],
        ]);
    }
}
