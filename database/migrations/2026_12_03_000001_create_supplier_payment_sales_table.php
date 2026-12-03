<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payment_sales', function (Blueprint $table) {
            $table->string('supplierPaymentId', 36);
            $table->string('saleId', 36);
            $table->primary(['supplierPaymentId', 'saleId'], 'supplier_payment_sales_primary');
            $table->index('saleId');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_sales');
    }
};
