<?php

namespace Tests\Feature;

use App\Models\SiteVisit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteVisitTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'analytics.path' => 'internal/demo-stats',
            'analytics.password' => 'test-analytics-secret',
            'analytics.session_key' => 'analytics_unlocked',
        ]);
    }

    public function test_login_page_visit_is_recorded(): void
    {
        $this->get(route('login'));

        $this->assertDatabaseCount('site_visits', 1);
        $this->assertDatabaseHas('site_visits', [
            'path' => '/login',
            'method' => 'GET',
            'is_authenticated' => false,
        ]);
    }

    public function test_health_check_is_not_tracked(): void
    {
        $this->get('/up');

        $this->assertDatabaseCount('site_visits', 0);
    }

    public function test_analytics_page_is_not_tracked(): void
    {
        $this->get(route('analytics.index'));

        $this->assertDatabaseCount('site_visits', 0);
    }

    public function test_analytics_requires_password_before_showing_stats(): void
    {
        SiteVisit::create([
            'visited_at' => now(),
            'path' => '/login',
            'method' => 'GET',
            'session_id' => 'test-session',
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'user_agent' => 'Test',
            'is_authenticated' => false,
        ]);

        $this->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Enter the analytics password', false)
            ->assertDontSee('Demo visit analytics', false);
    }

    public function test_analytics_shows_stats_after_correct_password(): void
    {
        SiteVisit::create([
            'visited_at' => now(),
            'path' => '/login',
            'method' => 'GET',
            'session_id' => 'test-session',
            'ip_hash' => hash('sha256', '127.0.0.1'),
            'user_agent' => 'Test',
            'is_authenticated' => false,
        ]);

        $this->post(route('analytics.authenticate'), [
            'password' => 'test-analytics-secret',
        ])->assertRedirect(route('analytics.index'));

        $this->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Demo visit analytics', false)
            ->assertSee('Total visits', false);
    }

    public function test_analytics_rejects_wrong_password(): void
    {
        $this->post(route('analytics.authenticate'), [
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('password');

        $this->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Enter the analytics password', false);
    }

    public function test_terms_page_is_public_and_read_only(): void
    {
        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('iloveludhiana.com', false)
            ->assertSee('Code Artisan Lab', false);
    }

    public function test_footer_shows_creator_credit_on_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Created by', false)
            ->assertSee('codeartisanlab.com', false)
            ->assertSee(route('terms'), false);
    }
}
