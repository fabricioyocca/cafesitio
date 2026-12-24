<?php

namespace Tests\Feature\Orders;

use App\Enums\StaffRole;
use App\Models\Branch;
use App\Models\BranchAssignment;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class OrdersPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([''])]
    #[TestWith(['mesas'])]
    #[TestWith(['personal'])]
    public function test_visitors_are_redirected_to_the_login(string $path): void
    {
        $this->get('/pedidos')->assertRedirect('/pedidos/login');
        $this->get('/pedidos/elegir')->assertRedirect('/pedidos/login');
        $this->get($this->ordersUrl($path))->assertRedirect('/pedidos/login');
    }

    /** Orders, tables, payments, register, sold out, staff, tables and QR, settings. */
    #[TestWith([StaffRole::Kitchen, [200, 403, 403, 403, 200, 403, 403, 403]])]
    #[TestWith([StaffRole::Waiter, [200, 200, 403, 403, 200, 403, 403, 403]])]
    #[TestWith([StaffRole::Cashier, [200, 200, 200, 200, 200, 403, 403, 403]])]
    #[TestWith([StaffRole::Manager, [200, 200, 200, 200, 200, 200, 200, 200]])]
    public function test_each_role_opens_its_own_pages(StaffRole $role, array $statuses): void
    {
        $this->actingAs(User::factory()->withRole($role)->create());

        foreach (['', 'mesas', 'cobros', 'caja', 'agotados', 'personal', 'mesas-y-qr', 'ajustes'] as $index => $path) {
            $this->assertSame($statuses[$index], $this->get($this->ordersUrl($path))->status(), "Unexpected answer in «{$path}».");
        }

        $this->get('/admin')->assertForbidden();
    }

    #[TestWith([StaffRole::Cashier])]
    #[TestWith([StaffRole::Manager])]
    public function test_nobody_opens_a_branch_where_they_do_not_work(StaffRole $role): void
    {
        $user = User::factory()->withRole($role)->create();
        $other = Branch::factory()->create();

        foreach (['', 'mesas', 'cobros', 'caja', 'personal', 'mesas-y-qr', 'ajustes', 'qr/mesas'] as $path) {
            $this->actingAs($user)->get($this->ordersUrl($path, $other))->assertNotFound();
        }
    }

    public function test_whoever_works_in_one_branch_goes_straight_to_it(): void
    {
        Branch::factory()->create();
        $branch = Branch::factory()->create();

        $this->actingAs(User::factory()->withRole(StaffRole::Waiter, $branch)->create())
            ->get('/pedidos')
            ->assertRedirect($this->ordersUrl(branch: $branch));
    }

    public function test_whoever_works_in_two_branches_chooses_between_them(): void
    {
        [$first, $second, $foreign] = Branch::factory(3)->create();
        $user = User::factory()->withRole(StaffRole::Waiter, $first)->withRole(StaffRole::Cashier, $second)->create();

        $this->actingAs($user)->get('/pedidos')->assertRedirect('/pedidos/elegir');
        $this->get('/pedidos/elegir')
            ->assertOk()
            ->assertSee([$this->ordersUrl(branch: $first), 'Mozo', $this->ordersUrl(branch: $second), 'Caja'])
            ->assertDontSee($foreign->name);
        $this->get($this->ordersUrl('caja', $first))->assertForbidden();
        $this->get($this->ordersUrl('caja', $second))->assertOk();
    }

    public function test_whoever_has_no_branch_today_is_told_what_to_do(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/pedidos')->assertRedirect('/pedidos/elegir');
        $this->get('/pedidos/elegir')->assertOk()->assertSee('Hoy no tenés una sucursal asignada');
        $this->get($this->ordersUrl())->assertNotFound();
    }

    public function test_signing_in_leads_to_the_branch(): void
    {
        $user = User::factory()->withRole(StaffRole::Waiter)->create();
        $this->enterOrdersPanel();

        Livewire::test(Login::class)
            ->fillForm(['email' => $user->email, 'password' => 'password'])
            ->call('authenticate')
            ->assertRedirect(url('/pedidos'));
    }

    public function test_access_by_dates_starts_and_ends_by_itself(): void
    {
        $user = User::factory()->create();
        BranchAssignment::factory()->for($user)->create(['starts_on' => '2026-03-06', 'ends_on' => '2026-03-06']);
        $statusAt = function (string $localTime) use ($user): int {
            $this->travelTo("{$localTime} America/Argentina/Buenos_Aires");

            return $this->actingAs($user->fresh())->get($this->ordersUrl())->status();
        };

        $this->assertSame(404, $statusAt('2026-03-05 20:00'));
        $this->assertSame(200, $statusAt('2026-03-06 08:00'));
        $this->assertSame(200, $statusAt('2026-03-07 03:30'));
        $this->assertSame(404, $statusAt('2026-03-07 04:30'));
    }

    public function test_access_by_weekdays(): void
    {
        $user = User::factory()->create();
        BranchAssignment::factory()->for($user)->create(['weekdays' => [5, 6]]);

        $this->travelTo('2026-03-05 12:00 America/Argentina/Buenos_Aires');
        $this->assertNull($user->roleAt($this->branch()->id));
        $this->travelTo('2026-03-06 12:00 America/Argentina/Buenos_Aires');
        $this->assertSame(StaffRole::Waiter, $user->roleAt($this->branch()->id));
    }

    public function test_the_most_specific_assignment_wins(): void
    {
        $this->travelTo('2026-03-06 12:00 America/Argentina/Buenos_Aires');
        $user = User::factory()->create();
        BranchAssignment::factory()->for($user)->create(['role' => StaffRole::Cashier, 'starts_on' => '2026-03-06', 'ends_on' => '2026-03-06']);
        BranchAssignment::factory()->for($user)->create(['role' => StaffRole::Kitchen, 'weekdays' => [5]]);
        BranchAssignment::factory()->for($user)->create(['role' => StaffRole::Waiter]);

        $this->assertSame(StaffRole::Cashier, $user->roleAt($this->branch()->id));
        $this->travel(7)->days();
        $this->assertSame(StaffRole::Kitchen, $user->roleAt($this->branch()->id));
        $this->travel(1)->days();
        $this->assertSame(StaffRole::Waiter, $user->roleAt($this->branch()->id));
    }

    public function test_deactivated_person_loses_every_access(): void
    {
        $user = User::factory()->withRole(StaffRole::Manager)->inactive()->create();

        $this->actingAs($user)->get('/pedidos')->assertForbidden();
        $this->get($this->ordersUrl())->assertForbidden();
        $this->actingAs(User::factory()->admin()->inactive()->create())->get('/admin')->assertForbidden();
    }

    /**
     * The screen stays open for hours, so the access is checked again on each action.
     */
    public function test_open_screen_stops_working_when_the_access_ends(): void
    {
        $user = User::factory()->withRole(StaffRole::Waiter)->create();
        $page = $this->actingAs($user)->get($this->ordersUrl())->assertOk();
        preg_match('/wire:snapshot="([^"]+)"[^>]*wire:id|wire:snapshot="([^"]+)"/', $page->content(), $matches);
        $snapshot = html_entity_decode($matches[1] ?: $matches[2], ENT_QUOTES);
        $poll = fn () => $this->actingAs($user->fresh())->withHeader('X-Livewire', '1')->postJson(
            app('livewire')->getUpdateUri(),
            ['_token' => csrf_token(), 'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]]],
        );

        $poll()->assertOk();
        $user->assignments()->delete();
        Livewire::flushState();
        $poll()->assertNotFound();
    }

    public function test_administrator_opens_every_branch_and_both_panels(): void
    {
        [$first, $second] = Branch::factory(2)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->get($this->ordersUrl(branch: $first))->assertOk()->assertSee('Administración');
        $this->get($this->ordersUrl('mesas', $second))->assertOk();
        $this->get('/pedidos/elegir')->assertSee([$first->name, $second->name]);
    }

    public function test_administration_links_to_the_orders_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertSee(['Panel de pedidos', url('/pedidos')]);
    }

    public function test_status_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->inactive()->create();

        $user->update(['is_active' => true, 'is_admin' => true]);

        $this->assertFalse($user->refresh()->is_active);
        $this->assertFalse($user->is_admin);
    }
}
