<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\School\Models\School;
use App\Modules\User\Services\AccountService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 2FA setup page — the QR code is drawn on the server as inline SVG, so the
 * page loads no QR script from a CDN.
 */
class TwoFactorSetupTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $school = School::create([
            'name' => 'Test School', 'is_active' => true, 'currency' => 'BDT',
            'timezone' => 'Asia/Dhaka', 'locale' => 'en', 'academic_year_pattern' => 'jan_dec',
        ]);
        $this->admin = User::factory()->create(['school_id' => $school->id, 'is_active' => true]);
        $this->admin->assignRole('admin');
    }

    public function test_setup_page_shows_a_server_rendered_qr_code(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.account.2fa.enable'))->assertOk();

        $html = $response->getContent();
        $this->assertStringContainsString('<svg', (string) $html);
        $this->assertStringNotContainsString('<?xml', (string) $html);
        $this->assertStringNotContainsString('qrcode.min.js', (string) $html);

        // The manual-entry code shown under the QR code is the secret kept for confirmation.
        $secret = (string) session('2fa_setup_secret');
        $this->assertNotSame('', $secret);
        $response->assertSee(trim(chunk_split($secret, 4, ' ')));
    }

    public function test_qr_svg_never_contains_the_secret_as_text(): void
    {
        $service = app(AccountService::class);
        $secret = $service->generateSecret();

        $svg = $service->qrCodeSvg($this->admin, $secret);

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringNotContainsString($secret, $svg);
    }
}
