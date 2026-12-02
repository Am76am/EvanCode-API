<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\InvoiceController;

// إنشاء فاتورة جديدة
Route::post('/invoices', [InvoiceController::class, 'store']);

// عرض فاتورة باستخدام رقمها
Route::get('/invoices/{id}', [InvoiceController::class, 'show']);

// عرض قائمة الفواتير مع البحث وتقسيم الصفحات
Route::get('/invoices', [InvoiceController::class, 'index']);
