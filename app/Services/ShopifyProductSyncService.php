<?php

namespace App\Services;

use App\Models\Product;
use Osiset\ShopifyApp\Contracts\ShopModel;
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;

class ShopifyProductSyncService
{
    public function syncProducts(ShopModel $shop): int
    {
        $api = $this->createApiClient($shop);
        $products = $this->fetchAllProducts($api);
        $syncedCount = 0;

        foreach ($products as $productData) {
            $this->syncProduct($productData);
            $syncedCount++;
        }

        return $syncedCount;
    }

    private function createApiClient(ShopModel $shop): BasicShopifyAPI
    {
        $options = new Options();
        $options->setVersion(config('shopify-app.api_version'));
        
        $session = new Session(
            $shop->getDomain()->toNative(),
            $shop->password
        );

        return new BasicShopifyAPI($options, $session);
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

            $response = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/products.json', $params);
            $products = $response['body']['products'] ?? [];
            
            $allProducts = array_merge($allProducts, $products);
            
            $pageInfo = $response['link']['next'] ?? null;
        } while ($pageInfo);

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