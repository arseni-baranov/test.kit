<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricesApiTest extends TestCase
{
    use RefreshDatabase;


    public function test_unauthorized_request_fails()
    {
        $response = $this->postJson('/api/prices', [
            'key' => 'wrong',
            'data' => []
        ]);


        $response->assertStatus(401)
            ->assertJson(['error' => 'Unauthorized']);
    }


    public function test_successful_price_insert()
    {
        config(['services.kit_api.key' => 'validkey']);


        $payload = [
            'key' => 'validkey',
            'data' => [[
                'external_id' => 'SKU-1',
                'name' => 'Test product',
                'prices' => [
                    ['region' => 'MOW', 'purchase' => 100, 'sale' => 150, 'discount' => 140],
                    ['region' => 'SPB', 'purchase' => 90, 'sale' => 140, 'discount' => 130]
                ]
            ]]
        ];


        $response = $this->postJson('/api/prices', $payload);


        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'processed_products' => 1,
                'price_rows_upserted' => 2
            ]);


        $this->assertDatabaseHas('products', ['external_id' => 'SKU-1']);
        $this->assertDatabaseHas('regions', ['code' => 'MOW']);
        $this->assertDatabaseHas('prices', ['purchase_price' => 100]);
    }


    public function test_too_many_products_fails()
    {
        config(['services.kit_api.key' => 'validkey']);


        $data = [];
        for ($i = 0; $i < 1001; $i++) {
            $data[] = [
                'external_id' => 'SKU-' . $i,
                'name' => 'P' . $i,
                'prices' => [
                    ['region' => 'MOW', 'purchase' => 100, 'sale' => 150, 'discount' => 140]
                ]
            ];
        }


        $response = $this->postJson('/api/prices', [
            'key' => 'validkey',
            'data' => $data
        ]);


        $response->assertStatus(413)
            ->assertJson(['error' => 'Too many products']);
    }
}
?>