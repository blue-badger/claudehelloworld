<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('shopify-app.app_name') }} - Dashboard</title>
    <script src="https://unpkg.com/@shopify/polaris@latest/build/esm/styles.css"></script>
    <link rel="stylesheet" href="https://unpkg.com/@shopify/polaris@latest/build/esm/styles.css">
    <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://unpkg.com/@shopify/polaris@latest/build/esm/index.js"></script>
</head>
<body>
    <div style="padding: 20px;">
        <div style="margin-bottom: 24px;">
            <h1 style="font-size: 24px; font-weight: 600; margin: 0;">{{ config('shopify-app.app_name') }}</h1>
            <p style="color: #6B7280; margin: 4px 0 0 0;">Data synchronization dashboard</p>
        </div>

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
        </div>
    </div>

    <script>
        function syncProducts() {
            alert('Run: php artisan shopify:sync-products bblaravelhelloworld.myshopify.com');
        }
        
        function syncCustomers() {
            alert('Run: php artisan shopify:sync-customers bblaravelhelloworld.myshopify.com');
        }
    </script>
</body>
</html>