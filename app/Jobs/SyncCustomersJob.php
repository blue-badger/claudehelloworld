<?php

namespace App\Jobs;

use App\Services\ShopifyCustomerSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Osiset\ShopifyApp\Contracts\ShopModel;

class SyncCustomersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ShopModel $shop
    ) {}

    public function handle(): void
    {
        $syncService = new ShopifyCustomerSyncService();
        $syncService->syncCustomers($this->shop);
    }
}
