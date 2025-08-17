<?php

namespace App\Jobs;

use App\Services\ShopifyProductSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Osiset\ShopifyApp\Contracts\ShopModel;

class SyncProductsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ShopModel $shop
    ) {}

    public function handle(): void
    {
        $syncService = new ShopifyProductSyncService();
        $syncService->syncProducts($this->shop);
    }
}
