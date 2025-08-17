<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="shopify-api-key" content="{{ \Osiset\ShopifyApp\Util::getShopifyConfig('api_key', $shopDomain ?? Auth::user()->name ) }}"/>
    <script src="https://cdn.shopify.com/shopifycloud/app-bridge.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('shopify-app.app_name') }} - Dashboard</title>
    <link rel="stylesheet" href="https://unpkg.com/@shopify/polaris@latest/build/esm/styles.css">
</head>
<body>
    <div style="padding: 20px;">
        <div style="margin-bottom: 24px;">
            <h1 style="font-size: 24px; font-weight: 600; margin: 0;">{{ config('shopify-app.app_name') }}</h1>
            <p style="color: #6B7280; margin: 4px 0 0 0;">Data synchronization dashboard</p>
        </div>

        @php
            $localProducts = \App\Models\Product::count();
            $localCustomers = \App\Models\Customer::count();
            
            $shopifyProducts = 0;
            $shopifyCustomers = 0;
            
            try {
                $options = new \Gnikyt\BasicShopifyAPI\Options();
                $options->setVersion(config('shopify-app.api_version'));
                $options->setApiSecret(config('shopify-app.api_secret'));
                
                $session = new \Gnikyt\BasicShopifyAPI\Session(
                    $shop->getDomain()->toNative(),
                    $shop->password
                );
                
                $api = new \Gnikyt\BasicShopifyAPI\BasicShopifyAPI($options);
                $api->setSession($session);
                
                $productResponse = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/products/count.json');
                $shopifyProducts = $productResponse['body']['count'] ?? 0;
                
                $customerResponse = $api->rest('GET', '/admin/api/' . config('shopify-app.api_version') . '/customers/count.json');
                $shopifyCustomers = $customerResponse['body']['count'] ?? 0;
            } catch (\Exception $e) {
                // Handle API errors gracefully
            }
        @endphp

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px;">
            <!-- Products Card -->
            <div style="background: white; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <h2 style="font-size: 18px; font-weight: 600; margin: 0 0 16px 0; color: #111827;">Products</h2>
                
                <div style="margin-bottom: 12px;">
                    <div style="font-size: 14px; color: #6B7280;">Shopify Store</div>
                    <div style="font-size: 24px; font-weight: 600; color: #059669;">{{ $shopifyProducts }}</div>
                </div>
                
                <div>
                    <div style="font-size: 14px; color: #6B7280;">Synced to Laravel</div>
                    <div style="font-size: 24px; font-weight: 600; color: #DC2626;">{{ $localProducts }}</div>
                </div>
                
                @if($shopifyProducts > 0)
                    <div style="margin-top: 12px; font-size: 12px; color: #6B7280;">
                        Sync Status: {{ $localProducts >= $shopifyProducts ? '✅ Complete' : '⚠️ Partial' }}
                    </div>
                @endif
            </div>

            <!-- Customers Card -->
            <div style="background: white; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <h2 style="font-size: 18px; font-weight: 600; margin: 0 0 16px 0; color: #111827;">Customers</h2>
                
                <div style="margin-bottom: 12px;">
                    <div style="font-size: 14px; color: #6B7280;">Shopify Store</div>
                    <div style="font-size: 24px; font-weight: 600; color: #059669;">{{ $shopifyCustomers }}</div>
                </div>
                
                <div>
                    <div style="font-size: 14px; color: #6B7280;">Synced to Laravel</div>
                    <div style="font-size: 24px; font-weight: 600; color: #DC2626;">{{ $localCustomers }}</div>
                </div>
                
                @if($shopifyCustomers > 0)
                    <div style="margin-top: 12px; font-size: 12px; color: #6B7280;">
                        Sync Status: {{ $localCustomers >= $shopifyCustomers ? '✅ Complete' : '⚠️ Partial' }}
                    </div>
                @endif
            </div>

            <!-- Sync Actions Card -->
            <div style="background: white; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <h2 style="font-size: 18px; font-weight: 600; margin: 0 0 16px 0; color: #111827;">Quick Actions</h2>
                
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <button onclick="syncProducts()" style="background: #008060; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">
                        Sync Products
                    </button>
                    <button onclick="syncCustomers()" style="background: #008060; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer;">
                        Sync Customers
                    </button>
                </div>
                
                <div style="margin-top: 12px; font-size: 12px; color: #6B7280;">
                    Manual sync commands available via CLI
                </div>
            </div>

            <!-- Sync Status Card -->
            <div style="background: white; border: 1px solid #E5E7EB; border-radius: 8px; padding: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); height: fit-content;">
                <h2 style="font-size: 18px; font-weight: 600; margin: 0 0 16px 0; color: #111827;">Sync Status</h2>
                
                @php
                    $runningJobs = \App\Models\SyncJob::where('status', 'running')->get();
                    $recentJobs = \App\Models\SyncJob::orderBy('created_at', 'desc')->limit(5)->get();
                @endphp
                
                <div id="running-jobs">
                    @if($runningJobs->count() > 0)
                        <div style="margin-bottom: 16px;">
                            <h3 style="font-size: 14px; font-weight: 600; margin-bottom: 8px; color: #F59E0B;">🔄 Running Jobs</h3>
                            @foreach($runningJobs as $job)
                                <div style="font-size: 12px; color: #6B7280; margin-bottom: 4px;">
                                    {{ $job->type }} sync @if($job->total_items)({{ $job->processed_items }}/{{ $job->total_items }})@endif - Started: {{ $job->started_at->format('H:i:s') }}
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                
                <div id="recent-jobs">
                    <h3 style="font-size: 14px; font-weight: 600; margin-bottom: 8px; color: #6B7280;">📋 Recent Jobs</h3>
                    @foreach($recentJobs->take(3) as $job)
                        <div style="font-size: 12px; margin-bottom: 4px; display: flex; justify-content: space-between;">
                            <span>
                                @if($job->status === 'completed') ✅ @elseif($job->status === 'failed') ❌ @else 🔄 @endif
                                {{ $job->type }} sync
                            </span>
                            <span style="color: {{ $job->status === 'completed' ? '#10B981' : ($job->status === 'failed' ? '#EF4444' : '#F59E0B') }};">
                                {{ $job->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        var SESSION_TOKEN_REFRESH_INTERVAL = {{ config('shopify-app.session_token_refresh_interval') }};
        var shopify;
        var sessionToken;
        
        document.addEventListener('DOMContentLoaded', () => {
            // Wait for App Bridge to load
            function initializeApp() {
                if (typeof window.shopifyAppBridge === 'undefined') {
                    setTimeout(initializeApp, 100);
                    return;
                }
                
                const apiKey = document.querySelector('meta[name="shopify-api-key"]').content;
                const host = new URLSearchParams(window.location.search).get('host');
                
                if (!host) {
                    console.error('Host parameter is missing from URL');
                    return;
                }
                
                shopify = window.shopifyAppBridge.createApp({
                    apiKey: apiKey,
                    host: host
                });
                
                retrieveToken();
                keepRetrievingToken();
            }
            
            initializeApp();
        });
        
        async function retrieveToken() {
            try {
                sessionToken = await shopify.idToken();
                window.sessionToken = sessionToken;
                console.log('Session token retrieved successfully');
            } catch (error) {
                console.error('Failed to retrieve session token:', error);
            }
        }
        
        function keepRetrievingToken() {
            setInterval(() => {
                retrieveToken();
            }, SESSION_TOKEN_REFRESH_INTERVAL);
        }
        
        async function syncProducts() {
            const button = event.target;
            button.disabled = true;
            button.textContent = 'Syncing...';
            
            try {
                if (!sessionToken) {
                    await retrieveToken();
                }
                
                const response = await fetch('/api/sync-products', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${sessionToken}`
                    }
                });
                
                const result = await response.json();
                alert(result.message);
                refreshPage();
            } catch (error) {
                console.error('Error:', error);
                alert('Sync failed: ' + error.message);
            } finally {
                button.disabled = false;
                button.textContent = 'Sync Products';
            }
        }
        
        async function syncCustomers() {
            const button = event.target;
            button.disabled = true;
            button.textContent = 'Syncing...';
            
            try {
                if (!sessionToken) {
                    await retrieveToken();
                }
                
                const response = await fetch('/api/sync-customers', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${sessionToken}`
                    }
                });
                
                const result = await response.json();
                alert(result.message);
                refreshPage();
            } catch (error) {
                console.error('Error:', error);
                alert('Sync failed: ' + error.message);
            } finally {
                button.disabled = false;
                button.textContent = 'Sync Customers';
            }
        }

        function refreshPage() {
            setTimeout(() => window.location.reload(), 2000);
        }
    </script>
</body>
</html>