<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFraudTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_rejects_a_fraudulent_transaction()
    {
        Http::fake([
            'https://api.fraude.falsa/*' => Http::response(['fraud' => true], 200),
            'https://api.pagamentos.falsa/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/api/payments', [
            'amount' => 100.00,
            'card_number' => '1234567812345678',
            'card_holder' => 'John Doe',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'recusado',
                     'payment_id' => null
                 ]);
    }
}
