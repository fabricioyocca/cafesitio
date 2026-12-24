<?php

namespace Tests\Feature\Branches;

use App\Enums\TakeawayMode;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Takeaway;
use App\Services\TakeawayAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTakeawayTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_chooses_the_branch_first(): void
    {
        [$first, $second] = Branch::factory(2)->create();
        $hidden = Branch::factory()->hidden()->create();

        $this->get('/para-llevar')
            ->assertOk()
            ->assertSee([route('takeaway.menu', ['branch' => $first->slug]), route('takeaway.menu', ['branch' => $second->slug])])
            ->assertDontSee($hidden->name);
    }

    public function test_with_a_single_branch_there_is_nothing_to_choose(): void
    {
        $branch = Branch::factory()->create();
        Branch::factory()->hidden()->create();

        $this->get('/para-llevar')->assertRedirect(route('takeaway.menu', ['branch' => $branch->slug]));
    }

    public function test_hidden_and_unknown_branches_do_not_exist_for_customers(): void
    {
        $hidden = Branch::factory()->hidden()->create();

        $this->get("/para-llevar/{$hidden->slug}")->assertNotFound();
        $this->get('/para-llevar/no-existe')->assertNotFound();
        $this->get('/para-llevar')->assertOk()->assertSee('no estamos tomando pedidos');
        $this->get('/')->assertDontSee('/para-llevar');
    }

    public function test_each_branch_has_its_own_cart_and_purchase(): void
    {
        [$first, $second] = Branch::factory(2)->create();
        $product = Product::factory()->create(['name' => 'Torta de nuez', 'takeaway_mode' => TakeawayMode::OnRequest]);

        $cookie = $this->post(route('takeaway.cart.store', ['branch' => $first->slug, 'product' => $product]), ['quantity' => 1])
            ->assertRedirectContains(route('takeaway.menu', ['branch' => $first->slug]))
            ->headers->getCookies();
        $token = collect($cookie)->first(fn ($cookie): bool => $cookie->getName() === TakeawayAccess::COOKIE);

        $this->assertNotNull($token);
        $this->assertSame($first->id, Takeaway::query()->sole()->branch_id);
        $this->withUnencryptedCookie($token->getName(), $token->getValue());
        $this->get(route('takeaway.cart', ['branch' => $first->slug]))->assertSee('Torta de nuez');
        $this->get(route('takeaway.cart', ['branch' => $second->slug]))->assertDontSee('Torta de nuez');
    }

    public function test_paused_branch_does_not_stop_the_others(): void
    {
        [$paused, $open] = Branch::factory(2)->create();
        $paused->update(['accepts_takeaway' => false]);
        $product = Product::factory()->create(['takeaway_mode' => TakeawayMode::OnRequest]);

        $this->get(route('takeaway.menu', ['branch' => $paused->slug]))->assertSee('no estamos tomando pedidos');
        $this->get(route('takeaway.menu', ['branch' => $open->slug]))->assertSee(route('takeaway.product', ['branch' => $open->slug, 'product' => $product]));
        $this->get('/')->assertSee(route('takeaway.start'));
    }
}
