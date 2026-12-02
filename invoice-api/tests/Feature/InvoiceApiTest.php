<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(string $customer = 'محمد الحميري'): array
    {
        return [
            'customer' => $customer,
            'items' => [
                [
                    'name' => 'رز بسمتي 10 كيلو',
                    'qty' => 1,
                    'price' => 18000,
                ],
                [
                    'name' => 'سكر 5 كيلو',
                    'qty' => 2,
                    'price' => 6500,
                ],
            ],
        ];
    }

    // 1. إنشاء فاتورة وحساب الضريبة
    public function test_it_creates_invoice_and_calculates_totals(): void
    {
        $response = $this->postJson(
            '/api/invoices',
            $this->validPayload()
        );

        $response->assertCreated();

        $this->assertEquals(
            31000,
            (float) $response->json('data.subtotal')
        );

        $this->assertEquals(
            4650,
            (float) $response->json('data.tax_amount')
        );

        $this->assertEquals(
            35650,
            (float) $response->json('data.total')
        );

        $this->assertDatabaseHas('invoices', [
            'customer' => 'محمد الحميري',
        ]);
    }

    // 2. رفض الكمية السالبة
    public function test_it_rejects_negative_quantity(): void
    {
        $payload = $this->validPayload();

        $payload['items'][0]['qty'] = -2;

        $response = $this->postJson('/api/invoices', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.qty');
    }

    // 3. رفض السعر المفقود
    public function test_it_rejects_missing_price(): void
    {
        $payload = $this->validPayload();

        unset($payload['items'][0]['price']);

        $response = $this->postJson('/api/invoices', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.price');
    }

    // 4. رفض قائمة المنتجات الفارغة
    public function test_it_rejects_empty_items(): void
    {
        $payload = $this->validPayload();

        $payload['items'] = [];

        $response = $this->postJson('/api/invoices', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('items');
    }

    // 5. تجاهل الإجمالي المرسل من العميل
    public function test_it_ignores_client_supplied_total(): void
    {
        $payload = [
            'customer' => 'خالد العولقي',
            'total' => 1,
            'items' => [
                [
                    'name' => 'حليب نيدو 900 جرام',
                    'qty' => 1,
                    'price' => 9800,
                ],
            ],
        ];

        $response = $this->postJson('/api/invoices', $payload);

        $response->assertCreated();

        $this->assertEquals(
            9800,
            (float) $response->json('data.subtotal')
        );

        $this->assertEquals(
            1470,
            (float) $response->json('data.tax_amount')
        );

        $this->assertEquals(
            11270,
            (float) $response->json('data.total')
        );
    }

    // 6. عرض فاتورة موجودة
    public function test_it_shows_existing_invoice(): void
    {
        $createResponse = $this->postJson(
            '/api/invoices',
            $this->validPayload()
        );

        $invoiceId = $createResponse->json('data.id');

        $response = $this->getJson("/api/invoices/{$invoiceId}");

        $response->assertOk()
            ->assertJsonPath(
                'message',
                'Invoice retrieved successfully'
            )
            ->assertJsonPath('data.id', $invoiceId);
    }

    // 7. رفض رقم فاتورة غير موجود
    public function test_it_returns_404_for_missing_invoice(): void
    {
        $response = $this->getJson('/api/invoices/99999');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Invoice not found');
    }

    // 8. البحث باسم الزبون
    public function test_it_searches_invoices_by_customer(): void
    {
        $this->postJson(
            '/api/invoices',
            $this->validPayload('محمد الحميري')
        );

        $this->postJson(
            '/api/invoices',
            $this->validPayload('فاطمة العريقي')
        );

        $this->postJson(
            '/api/invoices',
            $this->validPayload('محمد الشامي')
        );

        $response = $this->getJson(
            '/api/invoices?customer=محمد'
        );

        $response->assertOk();

        $this->assertEquals(
            2,
            $response->json('data.total')
        );
    }

    // 9. تقسيم الفواتير إلى صفحات
    public function test_it_paginates_invoices(): void
    {
        $this->postJson(
            '/api/invoices',
            $this->validPayload('الزبون الأول')
        );

        $this->postJson(
            '/api/invoices',
            $this->validPayload('الزبون الثاني')
        );

        $this->postJson(
            '/api/invoices',
            $this->validPayload('الزبون الثالث')
        );

        $response = $this->getJson(
            '/api/invoices?per_page=2&page=1'
        );

        $response->assertOk();

        $this->assertEquals(3, $response->json('data.total'));
        $this->assertEquals(2, $response->json('data.per_page'));
        $this->assertCount(2, $response->json('data.data'));

        $secondPage = $this->getJson(
            '/api/invoices?per_page=2&page=2'
        );

        $secondPage->assertOk();

        $this->assertCount(
            1,
            $secondPage->json('data.data')
        );
    }

    // 10. منع تكرار الفاتورة بالمفتاح نفسه
    public function test_it_prevents_duplicate_invoices_with_same_key(): void
    {
        $headers = [
            'Idempotency-Key' => 'invoice-test-001',
        ];

        $payload = $this->validPayload();

        $firstResponse = $this->postJson(
            '/api/invoices',
            $payload,
            $headers
        );

        $firstResponse->assertCreated();

        $firstId = $firstResponse->json('data.id');

        $secondResponse = $this->postJson(
            '/api/invoices',
            $payload,
            $headers
        );

        $secondResponse->assertOk();

        $this->assertEquals(
            $firstId,
            $secondResponse->json('data.id')
        );

        $this->assertDatabaseCount('invoices', 1);
    }
}
