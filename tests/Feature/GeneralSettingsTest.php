<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneralSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge(['site_name' => 'Acme Panel', 'currency' => 'BDT', 'theme' => 'dark'], $overrides);
    }

    public function test_guests_cannot_open_settings(): void
    {
        $this->get('/settings/general')->assertRedirect('/admin');
        $this->post('/settings/general', $this->payload())->assertRedirect('/admin');
    }

    public function test_settings_page_renders_with_defaults(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/settings/general')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings/General')
                ->where('settings.currency', 'USD')
                ->where('settings.header_logo_url', null)
                ->has('currencies'));
    }

    public function test_name_and_currency_are_saved_and_shared_everywhere(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post('/settings/general', $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('appName', 'Acme Panel')
            ->where('site.currency.code', 'BDT')
            ->where('site.currency.symbol', '৳')
            ->where('site.theme', 'dark'));

        $this->get('/dashboard')->assertSee('<title inertia>Acme Panel</title>', false);
    }

    public function test_logos_and_favicon_are_uploaded_replaced_and_removed(): void
    {
        Storage::fake('branding');
        $user = User::factory()->admin()->create();
        $settings = app(SiteSettings::class);

        $this->actingAs($user)->post('/settings/general', $this->payload([
            'header_logo' => UploadedFile::fake()->image('h.png', 200, 60),
            'favicon' => UploadedFile::fake()->image('fav.png', 64, 64),
        ]))->assertSessionHasNoErrors();

        $first = $settings->get('header_logo');
        $this->assertNotNull($first);
        Storage::disk('branding')->assertExists([$first, $settings->get('favicon')]);
        $this->get('/dashboard')->assertSee('rel="icon" href="/', false);

        // Replacing deletes the old file.
        $this->post('/settings/general', $this->payload(['header_logo' => UploadedFile::fake()->image('h2.png')]));
        Storage::disk('branding')->assertMissing($first);
        Storage::disk('branding')->assertExists($settings->get('header_logo'));

        // Removing clears the setting and the file.
        $favicon = $settings->get('favicon');
        $this->post('/settings/general', $this->payload(['remove_favicon' => true]));
        Storage::disk('branding')->assertMissing($favicon);
        $this->assertNull($settings->get('favicon'));
        $this->assertNotNull($settings->get('header_logo'));
    }

    public function test_footer_credits_are_editable_with_defaults(): void
    {
        $user = User::factory()->admin()->create();
        $year = date('Y');

        // Defaults: copyright on the left, developer credit on the right.
        $this->actingAs($user)->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('site.footer_credit_left', '© '.$year.' '.config('app.name').'. All rights reserved.')
            ->where('site.footer_credit', 'Software Development by {icon} Surokkha IT')
            ->where('site.footer_icon_url', '/images/surokkha.png')
            ->missing('site.footer_logo_url'));

        $this->post('/settings/general', $this->payload([
            'footer_credit' => 'Hacked by someone',
            'footer_credit_left' => 'Copyright {year} Phakal School',
        ]))->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('site.footer_credit', 'Software Development by {icon} Surokkha IT')
            ->where('site.footer_credit_left', 'Copyright '.$year.' Phakal School'));

        $this->get('/settings/general')->assertInertia(fn ($page) => $page
            ->missing('settings.footer_credit')
            ->where('settings.footer_credit_left', 'Copyright {year} Phakal School'));

        $this->post('/settings/general', $this->payload(['footer_credit_left' => '']))->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('site.footer_credit', 'Software Development by {icon} Surokkha IT')
            ->where('site.footer_credit_left', '© '.$year.' Acme Panel. All rights reserved.'));

        $this->post('/settings/general', $this->payload(['footer_credit_left' => str_repeat('x', 161)]))->assertSessionHasErrors('footer_credit_left');
    }

    public function test_a_legacy_footer_logo_is_cleaned_up_on_save(): void
    {
        Storage::fake('branding');
        $user = User::factory()->admin()->create();
        $settings = app(SiteSettings::class);

        Storage::disk('branding')->put('footer-logo-old.webp', 'x');
        $settings->set(['footer_logo' => 'footer-logo-old.webp']);

        $this->actingAs($user)->post('/settings/general', $this->payload())->assertSessionHasNoErrors();

        Storage::disk('branding')->assertMissing('footer-logo-old.webp');
        $this->assertNull($settings->get('footer_logo'));
    }

    public function test_validation_rejects_bad_input(): void
    {
        Storage::fake('branding');

        $this->actingAs(User::factory()->admin()->create())->post('/settings/general', [
            'site_name' => '',
            'currency' => 'XXX',
            'theme' => 'neon',
            'header_logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'),
            'favicon' => UploadedFile::fake()->create('big.png', 6144, 'image/png'),
        ])->assertSessionHasErrors(['site_name', 'currency', 'theme', 'header_logo', 'favicon']);
    }

    public function test_uploads_are_converted_to_webp_within_200kb(): void
    {
        Storage::fake('branding');

        // A noisy 1800x1200 image: a big, hard-to-compress PNG (well over 200 KB as a source).
        $img = imagecreatetruecolor(1800, 1200);
        mt_srand(7);
        for ($i = 0; $i < 60000; $i++) {
            imagefilledrectangle($img, $x = mt_rand(0, 1790), $y = mt_rand(0, 1190), $x + 10, $y + 10, imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        }
        $path = tempnam(sys_get_temp_dir(), 'img').'.png';
        imagepng($img, $path);
        $this->assertGreaterThan(200 * 1024, filesize($path));

        $this->actingAs(User::factory()->admin()->create())->post('/settings/general', $this->payload([
            'header_logo' => new UploadedFile($path, 'photo.png', 'image/png', null, true),
            'favicon' => UploadedFile::fake()->image('fav.jpg', 500, 500),
        ]))->assertSessionHasNoErrors();

        $settings = app(SiteSettings::class);

        foreach (['header_logo', 'favicon'] as $key) {
            $name = $settings->get($key);
            $this->assertStringEndsWith('.webp', $name);
            $bytes = Storage::disk('branding')->get($name);
            $this->assertSame('RIFF', substr($bytes, 0, 4));
            $this->assertSame('WEBP', substr($bytes, 8, 4));
            $this->assertLessThanOrEqual(200 * 1024, strlen($bytes), "$key is over 200 KB");
        }

        // Favicon is capped to 256px.
        $size = getimagesizefromstring(Storage::disk('branding')->get($settings->get('favicon')));
        $this->assertLessThanOrEqual(256, max($size[0], $size[1]));

        @unlink($path);
    }

    public function test_marksheet_signature_can_be_uploaded_and_removed(): void
    {
        Storage::fake('branding');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/settings/marksheet')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings/Marksheet')
                ->where('settings.signature_url', null)
                ->where('settings.watermark_url', null));

        $this->actingAs(User::factory()->teacher()->create())->get('/settings/marksheet')->assertRedirect('/dashboard');

        $this->actingAs($admin)->post('/settings/marksheet', [
            'marksheet_signature' => UploadedFile::fake()->image('sign.png', 400, 120),
            'marksheet_watermark' => UploadedFile::fake()->image('watermark.png', 600, 600),
        ])->assertSessionHasNoErrors();

        $settings = app(SiteSettings::class);
        $name = $settings->get('marksheet_signature');
        $watermark = $settings->get('marksheet_watermark');
        $this->assertNotNull($name);
        $this->assertNotNull($watermark);
        Storage::disk('branding')->assertExists($name);
        Storage::disk('branding')->assertExists($watermark);

        $this->actingAs($admin)->post('/settings/marksheet', [
            'remove_marksheet_signature' => true,
            'remove_marksheet_watermark' => true,
        ])->assertSessionHasNoErrors();

        Storage::disk('branding')->assertMissing($name);
        Storage::disk('branding')->assertMissing($watermark);
        $this->assertNull(app(SiteSettings::class)->get('marksheet_signature'));
        $this->assertNull(app(SiteSettings::class)->get('marksheet_watermark'));
    }

    public function test_certificate_settings_can_be_updated(): void
    {
        Storage::fake('branding');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/settings/certificate')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings/Certificate')
                ->where('variant', 'certificate')
                ->has('settings.logo_url')
                ->has('settings.signature_url')
                ->has('settings.background_url')
                ->where('settings.has_custom_background', false)
                ->missing('settings.board_en')
                ->missing('settings.exam_name'));

        $this->actingAs($admin)->get('/settings/testimonial')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Settings/Certificate')
                ->where('variant', 'testimonial'));

        $this->actingAs(User::factory()->teacher()->create())->get('/settings/certificate')->assertRedirect('/dashboard');

        $this->actingAs($admin)->post('/settings/certificate', [
            'certificate_logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            'certificate_signature' => UploadedFile::fake()->image('sign.png', 400, 120),
            'certificate_verifier_signature' => UploadedFile::fake()->image('verifier.png', 400, 120),
            'certificate_background' => UploadedFile::fake()->image('bg.png', 1200, 800),
            'principal_name' => 'Md. Principal',
            'principal_title' => 'Head Master',
            'verifier_label' => 'Checked by',
            'title_bn' => 'প্রশংসা পত্র',
        ])->assertSessionHasNoErrors();

        $settings = app(SiteSettings::class);
        $this->assertNotNull($settings->get('certificate_logo'));
        $this->assertNotNull($settings->get('certificate_signature'));
        $this->assertNotNull($settings->get('certificate_verifier_signature'));
        $this->assertNotNull($settings->get('certificate_background'));
        $this->assertSame('Md. Principal', $settings->get('certificate_principal_name'));
        Storage::disk('branding')->assertExists($settings->get('certificate_logo'));
        Storage::disk('branding')->assertExists($settings->get('certificate_signature'));
        Storage::disk('branding')->assertExists($settings->get('certificate_verifier_signature'));
        Storage::disk('branding')->assertExists($settings->get('certificate_background'));
    }

    public function test_admit_and_id_card_settings_can_be_updated(): void
    {
        Storage::fake('branding');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/settings/admit-card')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Settings/AdmitCard'));

        $this->actingAs($admin)->post('/settings/admit-card', [
            'admit_card_logo' => UploadedFile::fake()->image('admit-logo.png', 200, 200),
            'admit_card_signature' => UploadedFile::fake()->image('admit-sign.png', 400, 120),
        ])->assertSessionHasNoErrors();

        $settings = app(SiteSettings::class);
        $this->assertNotNull($settings->get('admit_card_logo'));
        $this->assertNotNull($settings->get('admit_card_signature'));

        $this->actingAs($admin)->get('/settings/id-card')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Settings/IdCard'));

        $this->actingAs($admin)->post('/settings/id-card', [
            'id_card_logo' => UploadedFile::fake()->image('id-logo.png', 200, 200),
            'id_card_signature' => UploadedFile::fake()->image('id-sign.png', 400, 120),
            'tagline' => 'Student Identity Card',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($settings->get('id_card_logo'));
        $this->assertNotNull($settings->get('id_card_signature'));
        $this->assertSame('Student Identity Card', $settings->get('id_card_tagline'));

        $this->actingAs(User::factory()->teacher()->create())->get('/settings/id-card')->assertRedirect('/dashboard');
    }
}
