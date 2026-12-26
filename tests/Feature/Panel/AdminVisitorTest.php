<?php

namespace Tests\Feature\Panel;

use App\Models\PageView;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminVisitorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admins_can_see_visitors(): void
    {
        $visitor = Visitor::factory()->create();

        $this->get(route('admin.visitors.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.visitors.index'))->assertRedirect(route('user.dashboard'));
        $this->actingAs(User::factory()->create())->get(route('admin.visitors.show', $visitor))->assertRedirect(route('user.dashboard'));
    }

    public function test_admin_sees_visitor_statistics_and_list(): void
    {
        $dhaka = Visitor::factory()->create([
            'device' => 'mobile', 'country_code' => 'BD', 'country' => 'Bangladesh', 'isp' => 'Grameenphone',
            'referrer' => 'https://www.facebook.com/', 'last_seen_at' => now(), 'last_page' => '/packages',
        ]);
        $london = Visitor::factory()->create([
            'device' => 'desktop', 'country_code' => 'GB', 'country' => 'United Kingdom', 'city' => 'London',
            'referrer' => null, 'first_seen_at' => now()->subDay(), 'last_seen_at' => now()->subHour(),
        ]);
        PageView::factory()->for($dhaka)->create(['path' => '/packages', 'viewed_at' => now()]);
        PageView::factory()->for($dhaka)->create(['path' => '/packages?page=2', 'viewed_at' => now()]);
        PageView::factory()->for($london)->create(['path' => '/', 'viewed_at' => now()->subDay()]);

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Visitors')
                ->where('summary.online', 1)
                ->where('summary.month_views', now()->day === 1 ? 2 : 3)
                ->has('daily', 30)
                ->where('daily.29.visitors', 1)
                ->where('daily.29.views', 2)
                ->has('monthly', 12)
                ->where('devices.0', ['key' => 'mobile', 'label' => 'Mobile', 'count' => 1])
                ->where('countries.0.count', 1)
                ->where('pages.0', ['path' => '/packages', 'count' => 2])
                ->where('visitors.total', 2)
                ->where('visitors.data.0.country', 'Bangladesh')
                ->where('visitors.data.0.source', 'Facebook')
                ->where('visitors.data.0.isp', 'Grameenphone')
                ->where('visitors.data.1.source', 'Direct')
            );
    }

    public function test_visitors_can_be_filtered(): void
    {
        Visitor::factory()->create(['device' => 'mobile', 'country_code' => 'BD', 'isp' => 'Robi Axiata']);
        Visitor::factory()->create(['device' => 'desktop', 'country_code' => 'GB', 'isp' => 'BT']);

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['country' => 'gb']))
            ->assertInertia(fn (Assert $page) => $page->where('visitors.total', 1)->where('visitors.data.0.isp', 'BT')->where('filters.country', 'GB'));

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['device' => 'mobile', 'search' => 'robi']))
            ->assertInertia(fn (Assert $page) => $page->where('visitors.total', 1)->where('visitors.data.0.isp', 'Robi Axiata'));

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index', ['range' => 12]))
            ->assertSessionHasErrors('range');
    }

    public function test_admin_can_clear_the_visitor_log(): void
    {
        $traveler = User::factory()->create();
        $visitor = Visitor::factory()->create(['user_id' => $traveler->id]);
        PageView::factory()->for($visitor)->create();
        PageView::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.visitors.clear'))
            ->assertRedirect(route('admin.visitors.index'));

        $this->assertDatabaseEmpty('visitors');
        $this->assertDatabaseEmpty('page_views');
        $this->assertModelExists($traveler);

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.index'))
            ->assertInertia(fn (Assert $page) => $page->where('summary.total', 0)->where('visitors.total', 0));
    }

    public function test_only_admins_can_clear_the_visitor_log(): void
    {
        $visitor = Visitor::factory()->create();

        $this->delete(route('admin.visitors.clear'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->delete(route('admin.visitors.clear'))->assertRedirect(route('user.dashboard'));

        $this->assertModelExists($visitor);
    }

    public function test_admin_sees_the_pages_a_visitor_opened(): void
    {
        $visitor = Visitor::factory()->create(['user_agent' => 'Mozilla/5.0 Test']);
        PageView::factory()->for($visitor)->create(['path' => '/visa', 'viewed_at' => now()->subMinutes(5)]);
        PageView::factory()->for($visitor)->create(['path' => '/contact', 'viewed_at' => now()]);

        $this->actingAs($this->admin)
            ->get(route('admin.visitors.show', $visitor))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/VisitorDetails')
                ->where('visitor.user_agent', 'Mozilla/5.0 Test')
                ->has('history', 2)
                ->where('history.0.path', '/contact')
            );
    }
}
