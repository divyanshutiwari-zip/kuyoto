<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->morphs('invoiceable');
            $t->morphs('billed');
            $t->string('seller_name');
            $t->string('seller_gstin', 20)->nullable();
            $t->string('buyer_name');
            $t->string('buyer_gstin', 20)->nullable();
            $t->json('lines');
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('tax');
            $t->unsignedInteger('total');
            $t->string('pdf_path')->nullable();
            $t->timestamp('issued_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
