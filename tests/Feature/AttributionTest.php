<?php

namespace Digbly\Core\Tests\Feature;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Tests\FeatureTestCase;

class AttributionTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_auth_pages_show_the_attribution(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token'] as $uri) {
            $this->assertAttribution($this->get($uri)->assertOk()->getContent());
        }
    }

    public function test_admin_pages_show_the_attribution(): void
    {
        $this->artisan('permission:generate');
        $user = User::factory()->create(['is_super_admin' => true]);

        $this->assertAttribution($this->actingAs($user, 'web')->get('/admin')->assertOk()->getContent());
    }

    private function assertAttribution(string $html): void
    {
        $this->assertStringContainsString('href="https://digbly.com"', $html);
        $this->assertStringContainsString('Powered by Digbly CMS', $html);
        $this->assertStringContainsString('Copyright &copy; 2026 Digbly', $html);
    }
}
