<?php

namespace App\Docs;

/**
 * Week 4: Advanced Filament, E-Commerce Capstone & Deployment
 */
class Week4
{
    public static function definition(): array
    {
        return [
            'id' => 'week-4',
            'label' => 'Week 4: E-Commerce & Deploy',
            'short_label' => 'WEEK 4 · CAPSTONE & DEPLOY',
            'coming_soon' => false,
            'pages' => [
                self::widgetsActionsNotifications(),
                self::ecommerceCatalogCheckout(),
                self::paymentsOrdersApiAi(),
                self::productionDeploymentShowcase(),
            ],
        ];
    }

    private static function widgetsActionsNotifications(): array
    {
        return [
            'slug' => 'widgets-actions-notifications',
            'nav_label' => 'Widgets, Actions & Notifications',
            'title' => 'Dashboard Widgets, Custom Actions & Notifications',
            'summary' => 'Create KPI summary cards (StatsOverviewWidget), data visualizations (ChartWidget), recent-activity tables, custom modal actions, and real-time database notifications.',
            'sections' => [
                [
                    'id' => 'kpi-stats-and-charts',
                    'level' => 2,
                    'heading' => 'StatsOverviewWidget & ChartWidget',
                    'lead' => 'Surface live revenue, order counts, and conversion trends right on the Filament dashboard.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Scaffold Dashboard Widgets',
                            'code' => <<<'BASH'
php artisan make:filament-widget RevenueStats --stats-overview
php artisan make:filament-widget OrdersChart --chart
php artisan make:filament-widget LatestOrders --table
BASH,
                        ],
                        [
                            'type' => 'paragraph',
                            'text' => 'Enable databaseNotifications() on your PanelProvider and trigger Filament\\Notifications\\Notification::make()->title("New Order")->sendToDatabase($admin) whenever a customer completes checkout.',
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function ecommerceCatalogCheckout(): array
    {
        return [
            'slug' => 'ecommerce-catalog-atomic-checkout',
            'nav_label' => 'Catalog, Cart & Checkout',
            'title' => 'E-Commerce Catalog, Cart & Atomic Checkout',
            'summary' => 'Design product/inventory schemas using integer cents/paisa, build multi-filter storefronts, session-based shopping cart services, and atomic checkout using DB::transaction() with lockForUpdate().',
            'sections' => [
                [
                    'id' => 'atomic-checkout-transaction',
                    'level' => 2,
                    'heading' => 'Integer Money & Atomic Checkout with lockForUpdate()',
                    'lead' => 'Store prices as unsigned integers (cents/paisa) and lock inventory rows to prevent overselling.',
                    'blocks' => [
                        [
                            'type' => 'diagram',
                            'diagram' => 'atomic-checkout',
                            'caption' => 'Atomic checkout pipeline: Session Cart → DB::transaction + lockForUpdate() → Order → Idempotent Webhook.',
                        ],
                        [
                            'type' => 'code',
                            'lang' => 'php',
                            'filename' => 'app/Services/CheckoutService.php',
                            'code' => <<<'PHP'
<?php

namespace App\Services;

use App\Models\{Order, Product, User};
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckoutService
{
    public function placeOrder(User $user, array $cartItems): Order
    {
        return DB::transaction(function () use ($user, $cartItems) {
            $totalCents = 0;

            foreach ($cartItems as $item) {
                $product = Product::whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock < $item['qty']) {
                    throw new RuntimeException("Insufficient stock for {$product->name}.");
                }

                $product->decrement('stock', $item['qty']);
                $totalCents += $product->price_cents * $item['qty'];
            }

            return Order::create([
                'user_id' => $user->id,
                'total_cents' => $totalCents,
                'status' => 'pending',
            ]);
        });
    }
}
PHP,
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function paymentsOrdersApiAi(): array
    {
        return [
            'slug' => 'payments-orders-api-ai-search',
            'nav_label' => 'Payments, API & AI Search',
            'title' => 'Payment Gateways, Order Pipeline & REST API / AI Search',
            'summary' => 'Integrate COD and eSewa/Khalti/Stripe with idempotent webhook verification, build order status pipelines & customer dashboards, and expose read-only /api/products with AI semantic search/MCP.',
            'sections' => [
                [
                    'id' => 'idempotent-webhooks-and-api',
                    'level' => 2,
                    'heading' => 'Idempotent Payment Webhooks & /api/products',
                    'lead' => 'Verify gateway signatures and guard against duplicate webhook deliveries.',
                    'blocks' => [
                        [
                            'type' => 'list',
                            'items' => [
                                'Support Cash on Delivery (COD) plus eSewa, Khalti, or Stripe checkout sessions.',
                                'Record gateway transaction_id with a unique index so retried webhooks never double-fulfill an order.',
                                'Track order status transitions: pending → paid → processing → shipped → delivered.',
                                'Expose read-only GET /api/products with JSON API Resources and AI semantic search.',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    private static function productionDeploymentShowcase(): array
    {
        return [
            'slug' => 'production-deployment-capstone',
            'nav_label' => 'Deployment & Capstone',
            'title' => 'Production Deployment, Capstone Showcase & Internship Prep',
            'summary' => 'Configure APP_DEBUG=false, route/config caching, and queue workers; deploy the end-to-end Blog/CMS & E-Commerce capstone project and onboard into the 3-month internship.',
            'sections' => [
                [
                    'id' => 'production-checklist',
                    'level' => 2,
                    'heading' => 'Production Hardening & Deployment Checklist',
                    'lead' => 'Optimize caches, lock down debug mode, and run Supervisor-managed queue workers.',
                    'blocks' => [
                        [
                            'type' => 'code',
                            'lang' => 'bash',
                            'filename' => 'Production Deploy Script',
                            'code' => <<<'BASH'
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
BASH,
                        ],
                        [
                            'type' => 'callout',
                            'variant' => 'tip',
                            'title' => 'Capstone Showcase & Internship Onboarding',
                            'text' => 'Verify APP_DEBUG=false, HTTPS redirects, backups, and queue health before presenting your live Blog/CMS & E-Commerce capstone for 3-month internship onboarding.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
