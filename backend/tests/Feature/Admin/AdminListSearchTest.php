<?php

namespace Tests\Feature\Admin;

use App\Livewire\AdminList;
use App\Models\Event;
use App\Models\MembershipPlan;
use App\Models\OrganizationMember;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminListSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'admin_full_access']));
    }

    public function test_event_search_is_livewire_backed_and_escapes_wildcards(): void
    {
        Event::factory()->create(['title' => 'Fun Run Samarinda']);
        Event::factory()->create(['title' => 'Fun Run Balikpapan']);

        $this->get('/admin/events?search=Samarinda')
            ->assertOk()
            ->assertSee('Fun Run Samarinda')
            ->assertDontSee('Fun Run Balikpapan');

        $this->get('/admin/events?search=%')
            ->assertOk()
            ->assertSee('Belum ada event', false);
    }

    public function test_membership_plan_search_includes_description(): void
    {
        MembershipPlan::factory()->create([
            'name' => 'Paket Dasar',
            'description' => 'Harga khusus pelari baru',
        ]);
        MembershipPlan::factory()->create([
            'name' => 'Paket Lama',
            'description' => 'Paket untuk arsip',
        ]);

        $this->get('/admin/membership-plans?search=pelari baru')
            ->assertOk()
            ->assertSee('Paket Dasar')
            ->assertDontSee('Paket Lama');
    }

    public function test_organization_search_includes_role_description(): void
    {
        OrganizationMember::factory()->create([
            'name' => 'Rina',
            'role_description' => 'Koordinator perlengkapan',
        ]);
        OrganizationMember::factory()->create([
            'name' => 'Dina',
            'role_description' => 'Koordinator dokumentasi',
        ]);

        $this->get('/admin/organization?search=perlengkapan')
            ->assertOk()
            ->assertSee('Rina')
            ->assertDontSee('Dina');
    }

    public function test_livewire_search_and_pagination_navigate_across_pages(): void
    {
        for ($i = 1; $i <= 35; $i++) {
            Participant::factory()->create([
                'name' => sprintf('Pelari Urut %02d', $i),
                'created_at' => now()->subMinutes($i),
            ]);
        }

        Livewire::test(AdminList::class, ['module' => 'participants'])
            ->call('navigate', ['scope' => 'all'])
            ->assertSee('Pelari Urut 01')
            ->assertDontSee('Pelari Urut 16')
            ->call('navigate', ['scope' => 'all', 'page' => '2'])
            ->assertSee('Pelari Urut 16')
            ->assertDontSee('Pelari Urut 01')
            ->call('navigate', ['scope' => 'all', 'page' => '3'])
            ->assertSee('Pelari Urut 31')
            ->assertDontSee('Pelari Urut 16')
            ->set('search', 'Pelari Urut 01')
            ->assertSee('Pelari Urut 01')
            ->assertDontSee('Pelari Urut 31');
    }
}
