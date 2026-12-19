<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_subscribe(): void
    {
        $response = $this->post(route('newsletter.store'), ['email' => 'Ana@Ejemplo.com ']);

        $response->assertRedirect(route('home').'#newsletter');
        $response->assertSessionHas('newsletter_status');
        $this->assertDatabaseHas('subscribers', ['email' => 'ana@ejemplo.com']);
    }

    public function test_subscribing_twice_keeps_a_single_record(): void
    {
        Subscriber::factory()->create(['email' => 'ana@ejemplo.com']);

        $this->post(route('newsletter.store'), ['email' => 'ana@ejemplo.com'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('subscribers', 1);
    }

    public function test_invalid_email_is_rejected_with_a_spanish_message(): void
    {
        $response = $this->from(route('home'))->post(route('newsletter.store'), ['email' => 'no-es-un-correo']);

        $response->assertSessionHasErrors(['email' => 'Revisá el formato del correo electrónico.']);
        $this->assertDatabaseCount('subscribers', 0);
    }

    public function test_subscriptions_are_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('newsletter.store'), ['email' => "persona{$attempt}@ejemplo.com"]);
        }

        $this->post(route('newsletter.store'), ['email' => 'otra@ejemplo.com'])->assertTooManyRequests();
    }
}
