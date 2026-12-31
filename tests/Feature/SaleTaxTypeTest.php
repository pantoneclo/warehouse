<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckApiKey;
use App\Jobs\SyncWebhookOrderStocks;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SaleTaxTypeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sales_table_has_tax_type_column(): void
    {
        $this->assertTrue(Schema::hasColumn('sales', 'tax_type'));
        $this->assertTrue(Schema::hasColumn('sale_items', 'combo_code'));
    }

    public function test_webhook_order_stores_inclusive_tax_type_on_sale(): void
    {
        Bus::fake([SyncWebhookOrderStocks::class]);

        $product = Product::first();
        $warehouse = Warehouse::where('country_code', 'SI')->first() ?? Warehouse::first();
        $this->assertNotNull($product);
        $this->assertNotNull($warehouse);

        $orderNo = 'TEST_TAX_WH_' . uniqid();

        $response = $this->withoutMiddleware(CheckApiKey::class)
            ->postJson('/api/webhook/order', [
                'warehouse' => $warehouse->country_code,
                'order_no' => $orderNo,
                'tax_rate' => 19,
                'tax_amount' => 16.95,
                'discount' => 0,
                'shipping' => 0,
                'grand_total' => 106.13,
                'received_amount' => 106.13,
                'paid_amount' => 106.13,
                'payment_type' => 1,
                'payment_status' => Sale::PAID,
                'currency' => 'EUR',
                'date' => '2026-12-31',
                'customer' => [
                    'name' => 'Tax Test Customer',
                    'email' => 'tax-test@example.com',
                    'phone' => '123456789',
                    'country' => 'DE',
                    'city' => 'Berlin',
                    'address' => 'Test St 1',
                ],
                'items' => [
                    [
                        'code' => $product->code,
                        'quantity' => 1,
                        'price' => 106.13,
                    ],
                ],
            ]);

        $response->assertStatus(200);
        $sale = Sale::where('order_no', $orderNo)->firstOrFail();
        $this->assertSame(Sale::INCLUSIVE, (int) $sale->tax_type);
        $this->assertEqualsWithDelta(19.0, (float) $sale->tax_rate, 0.01);
        $this->assertEqualsWithDelta(16.95, (float) $sale->tax_amount, 0.01);
    }

    public function test_sale_prepare_attributes_exposes_tax_type_and_order_tax_type(): void
    {
        $customer = Customer::first();
        $warehouse = Warehouse::first();
        $sale = Sale::create([
            'date' => '2026-12-31',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'tax_rate' => 19,
            'tax_amount' => 10,
            'tax_type' => Sale::INCLUSIVE,
            'discount' => 0,
            'shipping' => 0,
            'grand_total' => 100,
            'received_amount' => 0,
            'paid_amount' => 0,
            'payment_type' => 1,
            'status' => 1,
            'payment_status' => Sale::UNPAID,
            'order_no' => 'TEST_ATTR_' . uniqid(),
        ]);

        $attrs = $sale->prepareAttributes();
        $this->assertSame(Sale::INCLUSIVE, (int) ($attrs['tax_type'] ?? 0));
        $this->assertSame(Sale::INCLUSIVE, (int) ($attrs['order_tax_type'] ?? 0));
    }
}
