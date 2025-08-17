<?php

namespace App\Jobs;

use App\Models\Customer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Osiset\ShopifyApp\Contracts\Objects\Values\ShopDomain;
use stdClass;

class ProcessCustomerWebhook implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $shopDomain,
        public stdClass $data
    ) {}

    public function handle(): void
    {
        \Log::info('Processing customer webhook', ['shop' => $this->shopDomain, 'customer_id' => $this->data->id ?? 'unknown']);
        
        $customerData = json_decode(json_encode($this->data), true);

        Customer::updateOrCreate(
            ['shopify_id' => $customerData['id']],
            [
                'email' => $customerData['email'],
                'first_name' => $customerData['first_name'],
                'last_name' => $customerData['last_name'],
                'phone' => $customerData['phone'],
                'addresses' => json_encode($customerData['addresses']),
                'accepts_marketing' => $customerData['accepts_marketing'] ?? false,
                'state' => $customerData['state'],
                'orders_count' => $customerData['orders_count'] ?? 0,
                'total_spent' => $customerData['total_spent'] ?? 0,
                'tags' => $customerData['tags'] ?? '',
                'shopify_created_at' => $customerData['created_at'],
                'shopify_updated_at' => $customerData['updated_at'],
            ]
        );
        
        \Log::info('Customer webhook processed successfully', ['shop' => $this->shopDomain, 'customer_id' => $customerData['id']]);
    }
}
