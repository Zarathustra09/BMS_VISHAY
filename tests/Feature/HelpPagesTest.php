<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public Documentation and Support pages: reachable without signing in, and linked from the
 * footers so someone locked out can still find help.
 */
class HelpPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_open_the_documentation_and_support_pages(): void
    {
        $this->get(route('documentation'))->assertOk()->assertSee('Connecting a sensor');
        $this->get(route('support'))->assertOk()->assertSee('Troubleshooting');
    }

    public function test_the_documentation_leaves_out_modules_that_do_not_ship(): void
    {
        $this->get(route('documentation'))
            ->assertOk()
            ->assertDontSee('Work Order')
            ->assertDontSee('Buildings')
            ->assertDontSee('AI ');
    }

    public function test_the_sign_in_and_app_footers_link_to_both_pages(): void
    {
        $this->get(route('login'))
            ->assertSee(route('documentation'), false)
            ->assertSee(route('support'), false);

        $this->actingAs(User::factory()->create())
            ->get(route('profile.index'))
            ->assertSee(route('documentation'), false)
            ->assertSee(route('support'), false);
    }

    public function test_the_support_page_shows_the_configured_contact_or_falls_back_to_the_administrator(): void
    {
        $this->get(route('support'))->assertSee('Contact your site')->assertDontSee('mailto:', false);

        config(['app.support.email' => 'help@example.test', 'app.support.phone' => '+65 6123 4567']);

        $this->get(route('support'))
            ->assertSee('mailto:help@example.test', false)
            ->assertSee('tel:+6561234567', false)
            ->assertDontSee('Contact your site');
    }
}
