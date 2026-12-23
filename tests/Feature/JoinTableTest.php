<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Services\TableAccess;
use App\Services\TableSessionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class JoinTableTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    public function test_correct_code_opens_a_tab_and_enables_ordering(): void
    {
        Product::factory()->create();
        $table = TableSession::factory()->create(['code' => '4821'])->table;
        $this->get($table->menuUrl())->assertSee('Empezar a pedir')->assertDontSee('product-card__order', false);

        $response = $this->join($table, '4821', 'Ana');

        $response->assertRedirect($table->menuUrl());
        $token = $response->getCookie(TableAccess::COOKIE)->getValue();
        $this->assertDatabaseHas('table_guests', ['name' => 'Ana', 'token_hash' => hash('sha256', $token)]);
        $this->withCookie(TableAccess::COOKIE, $token)
            ->get($table->menuUrl())
            ->assertSee('Hola, Ana')
            ->assertSee('product-card__order', false);
    }

    public function test_cookie_cannot_be_read_by_scripts(): void
    {
        $table = TableSession::factory()->create(['code' => '4821'])->table;

        $cookie = $this->join($table, '4821')->getCookie(TableAccess::COOKIE);

        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_wrong_code_is_rejected(): void
    {
        $table = TableSession::factory()->create(['code' => '4821'])->table;

        $this->join($table, '1111')
            ->assertSessionHasErrors(['code' => "Ese no es el código de la {$table->name()}. Revisalo con el personal."])
            ->assertCookieMissing(TableAccess::COOKIE);

        $this->assertDatabaseEmpty('table_guests');
    }

    public function test_code_of_another_table_is_rejected(): void
    {
        TableSession::factory()->create(['code' => '4821']);
        $otherTable = TableSession::factory()->create(['code' => '7777'])->table;

        $this->join($otherTable, '4821')->assertSessionHasErrors('code');
    }

    public function test_code_stops_working_when_the_table_is_closed(): void
    {
        $table = TableSession::factory()->closed()->create(['code' => '4821'])->table;

        $this->join($table, '4821')
            ->assertSessionHasErrors(['code' => "La {$table->name()} todavía no está abierta. Pedile al personal que la abra y te dé el código."]);
    }

    public function test_attempts_on_a_closed_table_do_not_block_it_once_opened(): void
    {
        config(['ordering.join_attempts.per_address' => 1]);
        $table = DiningTable::factory()->create();
        $this->join($table, '1234');
        $this->join($table, '1234');

        $session = app(TableSessionManager::class)->open($table);

        $this->join($table, $session->code)->assertSessionHasNoErrors();
    }

    #[TestWith(['', 'Ana', 'code'])]
    #[TestWith(['12', 'Ana', 'code'])]
    #[TestWith(['abcd', 'Ana', 'code'])]
    #[TestWith(['4821', '', 'name'])]
    public function test_invalid_input_is_rejected(string $code, string $name, string $field): void
    {
        $table = TableSession::factory()->create(['code' => '4821'])->table;

        $this->join($table, $code, $name)->assertSessionHasErrors($field);
    }

    public function test_too_many_failed_attempts_from_one_address_block_only_that_address(): void
    {
        config(['ordering.join_attempts.per_address' => 3]);
        $table = TableSession::factory()->create(['code' => '4821'])->table;
        foreach (range(1, 3) as $attempt) {
            $this->join($table, '0000');
        }

        $this->join($table, '4821')->assertSessionHasErrors('code');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->join($table, '4821')->assertSessionHasNoErrors();
    }

    public function test_table_is_blocked_after_many_addresses_fail_until_the_code_is_renewed(): void
    {
        config(['ordering.join_attempts.per_table' => 3]);
        $session = TableSession::factory()->create(['code' => '4821']);
        $table = $session->table;
        foreach (range(1, 4) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$attempt}"])->join($table, '0000');
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])->join($table, '4821')->assertSessionHasErrors('code');
        $this->assertTrue(app(TableAccess::class)->isBlocked($table));

        app(TableSessionManager::class)->renewCode($session);

        $this->assertFalse(app(TableAccess::class)->isBlocked($table->refresh()));
        $this->join($table, '4821')->assertSessionHasErrors('code');
        $this->join($table, $session->code)->assertSessionHasNoErrors();
    }

    public function test_correct_codes_do_not_use_up_the_attempts(): void
    {
        config(['ordering.join_attempts.per_address' => 2]);
        $table = TableSession::factory()->create(['code' => '4821'])->table;

        foreach (['Ana', 'Bruno', 'Carla', 'Diego'] as $name) {
            $this->join($table, '4821', $name)->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('table_guests', 4);
    }

    public function test_joining_again_keeps_the_same_tab(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->join($guest->session->table, $guest->session->code, 'Otra');

        $this->assertSame([$guest->id], TableGuest::query()->pluck('id')->all());
    }

    private function join(DiningTable $table, string $code, string $name = 'Ana')
    {
        return $this->from($table->menuUrl())->post(route('table.join', ['table' => $table->token]), ['code' => $code, 'name' => $name]);
    }
}
