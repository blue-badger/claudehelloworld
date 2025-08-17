<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Osiset\ShopifyApp\Contracts\Objects\Values\ShopDomain;
use stdClass;

class ProcessProductWebhook implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $shopDomain,
        public stdClass $data
    ) {}

    public function handle(): void
    {
        \Log::info('Processing product webhook', ['shop' => $this->shopDomain, 'product_id' => $this->data->id ?? 'unknown']);
        
        $productData = json_decode(json_encode($this->data), true);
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
                'price' => is_array($firstVariant) ? ($firstVariant['price'] ?? null) : null,
                'sku' => $firstVariant['sku'] ?? null,
                'inventory_quantity' => $firstVariant['inventory_quantity'] ?? 0,
                'shopify_created_at' => $productData['created_at'],
                'shopify_updated_at' => $productData['updated_at'],
            ]
        );
        
        \Log::info('Product webhook processed successfully', ['shop' => $this->shopDomain, 'product_id' => $productData['id']]);
    }
}
