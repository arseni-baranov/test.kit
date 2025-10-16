<?php

namespace App\Http\Controllers;

use App\Models\Price;
use App\Models\Product;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PriceController extends Controller
{
    public function update(Request $request)
    {
        // Авторизация по ключу
        $apiKey = $request->input('key');
        if ($apiKey !== config('services.kit_api.key')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->input('data');
        if (!is_array($data)) {
            return response()->json(['error' => 'Invalid data format, must be array']);
        }

        if (count($data) > 1000) {
            return response()->json(['error' => 'Too many products', 'limit' => 1000], 413);
        }

        $products = [];
        $regionsSet = [];
        foreach ($data as $item) {
            if (!isset($item['external_id'], $item['prices'])) continue;
            $products[] = $item;
            foreach ($item['prices'] as $price) {
                $regionsSet[$price['region']] = true;
            }
        }

        DB::beginTransaction();
        try {
            // Обеспечим наличие всех регионов
            $existingRegions = Region::whereIn('code', array_keys($regionsSet))->get()->keyBy('code');
            foreach ($regionsSet as $code => $_) {
                if (!$existingRegions->has($code)) {
                    $region = Region::create(['code' => $code, 'name' => $code]);
                    $existingRegions[$code] = $region;
                }
            }

            // Обеспечим наличие всех продуктов
            $externalIds = array_column($products, 'external_id');
            $existingProducts = Product::whereIn('external_id', $externalIds)->get()->keyBy('external_id');
            foreach ($products as $prod) {
                if (!$existingProducts->has($prod['external_id'])) {
                    $product = Product::create([
                        'external_id' => $prod['external_id'],
                        'name' => $prod['name'] ?? null,
                    ]);
                    $existingProducts[$prod['external_id']] = $product;
                }
            }

            // Подготовим массив для upsert
            $upsertRows = [];
            $now = now();
            foreach ($products as $prod) {
                $pid = $existingProducts[$prod['external_id']]->id;
                foreach ($prod['prices'] as $price) {
                    $rid = $existingRegions[$price['region']]->id;
                    $upsertRows[] = [
                        'product_id' => $pid,
                        'region_id' => $rid,
                        'purchase_price' => $price['purchase'],
                        'sale_price' => $price['sale'],
                        'discount_price' => $price['discount'],
                        'updated_at' => $now,
                        'created_at' => $now,
                    ];
                }
            }

            // Массовое обновление/вставка
            Price::upsert(
                $upsertRows,
                ['product_id', 'region_id'],
                ['purchase_price', 'sale_price', 'discount_price', 'updated_at']
            );

            DB::commit();

            return response()->json([
                'status' => 'ok',
                'processed_products' => count($products),
                'price_rows_upserted' => count($upsertRows),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
