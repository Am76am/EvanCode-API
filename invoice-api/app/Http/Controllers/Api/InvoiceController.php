<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    /**
     * إنشاء فاتورة جديدة.
     */
    public function store(Request $request)
    {
         $idempotencyKey = $request->header('Idempotency-Key');
        // 1. التحقق من صحة البيانات
        $validated = $request->validate([
            'customer' => ['required', 'string', 'max:150'],

            'items' => ['required', 'array', 'min:1'],

            'items.*.name' => [
                'required',
                'string',
                'max:150'
            ],

            'items.*.qty' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999'
            ],

            'items.*.price' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999'
            ],
        ]);

       if ($idempotencyKey !== null) {
         $idempotencyKey = trim($idempotencyKey);

       if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
        return response()->json([
            'message' => 'Invalid Idempotency-Key',
        ], 422);
      }

      $existingInvoice = Invoice::with('items')
        ->where('idempotency_key', $idempotencyKey)
        ->first();

       if ($existingInvoice) {
        return response()->json([
            'message' => 'Invoice already exists',
            'data' => $existingInvoice,
        ], 200);
       }
      }

        // 2. حساب مجموع الأصناف
        $subtotal = 0;

        $items = [];

        foreach ($validated['items'] as $item) {

            $itemTotal = round(
                (float) $item['qty'] * (float) $item['price'],
                2
            );

            $subtotal += $itemTotal;

            $items[] = [
                'name' => $item['name'],
                'quantity' => $item['qty'],
                'price' => $item['price'],
                'total' => $itemTotal,
            ];
        }

        // 3. حساب الضريبة والإجمالي
        $taxRate = 0.15;

        $subtotal = round($subtotal, 2);

        $taxAmount = round($subtotal * $taxRate, 2);

        $total = round($subtotal + $taxAmount, 2);

        // 4. حفظ الفاتورة وبنودها داخل Transaction
        $invoice = DB::transaction(function () use (
            $validated,
            $items,
            $subtotal,
            $taxRate,
            $taxAmount,
            $total,
            $idempotencyKey
        ) {

            $invoice = Invoice::create([
                'customer' => $validated['customer'],
                'subtotal' => $subtotal,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'currency' => 'YER',
                'idempotency_key' => $idempotencyKey,
            ]);

            $invoice->items()->createMany($items);

            return $invoice->load('items');
        });

        // 5. إرجاع الاستجابة
        return response()->json([
            'message' => 'Invoice created successfully',

            'data' => $invoice,

        ], 201);
    }

   
public function show(string $id)
{
    $invoice = Invoice::with('items')->find($id);

    if ($invoice === null) {
        return response()->json([
            'message' => 'Invoice not found',
        ], 404);
    }

    return response()->json([
        'message' => 'Invoice retrieved successfully',
        'data' => $invoice,
    ], 200);
}

    /**
     * عرض قائمة الفواتير.
     */
    public function index(Request $request)
{
    $request->validate([
        'customer' => ['nullable', 'string', 'max:150'],
        'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
    ]);

    $query = Invoice::with('items');

    // البحث باسم الزبون
    if ($request->filled('customer')) {
        $query->where(
            'customer',
            'LIKE',
            '%' . $request->customer . '%'
        );
    }

    // تقسيم النتائج إلى صفحات
    $invoices = $query
        ->latest()
        ->paginate($request->input('per_page', 10));

    return response()->json([
        'message' => 'Invoices retrieved successfully',
        'data' => $invoices,
    ], 200);
}
}
