<?php

namespace App\Console\Commands;

use App\Services\ShopifyCustomerSyncService;
use Illuminate\Console\Command;
use App\Models\User;

class SyncShopifyCustomers extends Command
{
    protected $signature = 'shopify:sync-customers {shop : The shop domain to sync}';
    protected $description = 'Sync customers from Shopify to local database';

    public function handle()
    {
        $shopDomain = $this->argument('shop');
        
        $shop = User::where('name', $shopDomain)->first();
        if (!$shop) {
            $this->error("Shop {$shopDomain} not found. Make sure the shop is authenticated first.");
            return 1;
        }

        $this->info('Syncing customers from Shopify...');
        
        $customerService = new ShopifyCustomerSyncService();
        $customerCount = $customerService->syncCustomers($shop);
        
        $this->info("Successfully synced {$customerCount} customers!");
        return 0;
    }
}
