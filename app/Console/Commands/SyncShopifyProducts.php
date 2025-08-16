<?php

namespace App\Console\Commands;

use App\Services\ShopifyProductSyncService;
use Illuminate\Console\Command;
use App\Models\User;

class SyncShopifyProducts extends Command
{
    protected $signature = 'shopify:sync-products {shop : The shop domain to sync}';
    protected $description = 'Sync products from Shopify to local database';

    public function handle()
    {
        $shopDomain = $this->argument('shop');
        
        $shop = User::where('name', $shopDomain)->first();
        if (!$shop) {
            $this->error("Shop {$shopDomain} not found. Make sure the shop is authenticated first.");
            return 1;
        }

        $this->info('Syncing products from Shopify...');
        
        $productService = new ShopifyProductSyncService();
        $productCount = $productService->syncProducts($shop);
        
        $this->info("Successfully synced {$productCount} products!");
        return 0;
    }
}
