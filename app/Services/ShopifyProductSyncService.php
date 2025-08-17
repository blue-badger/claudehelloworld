<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SyncJob;
use Osiset\ShopifyApp\Contracts\ShopModel;
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;

class ShopifyProductSyncService
{
    public function syncProducts(ShopModel $shop): int
    {
        $syncJob = SyncJob::create([
            'type' => 'products',
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            \Log::info('Starting product sync for shop', ['shop' => $shop->name, 'sync_job_id' => $syncJob->id]);
            
            $api = $this->createApiClient($shop);
            $products = $this->fetchAllProducts($api);
            
            $syncJob->update(['total_items' => count($products)]);
            \Log::info('Fetched products from Shopify', ['count' => count($products), 'sync_job_id' => $syncJob->id]);
            
            $syncedCount = 0;

            foreach ($products as $productData) {
                $this->syncProduct($productData);
                $syncedCount++;
                $syncJob->update(['processed_items' => $syncedCount]);
            }

            $syncJob->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            \Log::info('Product sync completed', ['synced_count' => $syncedCount, 'sync_job_id' => $syncJob->id]);
            return $syncedCount;
        } catch (\Exception $e) {
            $syncJob->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
            throw $e;
        }
    }

    private function createApiClient(ShopModel $shop): BasicShopifyAPI
    {
        $options = new Options();
        $options->setVersion(config('shopify-app.api_version'));
        $options->setApiSecret(config('shopify-app.api_secret'));
        
        $session = new Session(
            $shop->getDomain()->toNative(),
            $shop->password
        );

        $api = new BasicShopifyAPI($options);
        $api->setSession($session);
        return $api;
    }

    private function fetchAllProducts(BasicShopifyAPI $api): array
    {
        $allProducts = [];
        $pageInfo = null;

        do {
            $params = ['limit' => 250];
            if ($pageInfo) {
                $params['page_info'] = $pageInfo;
            }

            \Log::info('Making API request for products', ['params' => $params]);
            
            try {
                $response = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/products.json', $params);
                \Log::info('API response received', ['status' => $response['status'] ?? 'unknown']);
                
                $responseBody = $response['body']->toArray();
                $products = $responseBody['products'] ?? [];
                \Log::info('Products in this batch', ['count' => count($products)]);
                
                $allProducts = array_merge($allProducts, $products);
                
                $pageInfo = $response['link']['next'] ?? null;
            } catch (\Exception $e) {
                \Log::error('API request failed', ['error' => $e->getMessage()]);
                break;
            }
        } while ($pageInfo);

        \Log::info('Total products fetched', ['total' => count($allProducts)]);
        return $allProducts;
    }

    private function syncProduct(array $productData): void
    {
        $variants = $productData['variants'] ?? [];
        $firstVariant = $variants[0] ?? null;

        Product::updateOrCreate(
            ['shopify_id' => $productData['id']],
            [
                'title' => $productData['title'],
                'body_html' => $productData['body_html'],
                'vendor' => $productData['vendor'],
                'product_type' => $productData['product_type'],
                'handle' => $productData['handle'],
                'images' => json_encode($productData['images']),
                'variants' => json_encode($variants),
                'options' => json_encode($productData['options']),
                'status' => $productData['status'],
                'price' => $firstVariant['price'] ?? null,
                'sku' => $firstVariant['sku'] ?? null,
                'inventory_quantity' => $firstVariant['inventory_quantity'] ?? 0,
                'shopify_created_at' => $productData['created_at'],
                'shopify_updated_at' => $productData['updated_at'],
            ]
        );
    }
}