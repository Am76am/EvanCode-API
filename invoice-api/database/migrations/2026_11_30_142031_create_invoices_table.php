
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            $table->string('customer', 150);

            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_rate', 5, 4)->default(0.1500);
            $table->decimal('tax_amount', 14, 2);
            $table->decimal('total', 14, 2);

            $table->char('currency', 3)->default('YER');

            $table->string('idempotency_key', 100)
                ->nullable()
                ->unique();

            $table->timestamps();

            $table->index('customer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
