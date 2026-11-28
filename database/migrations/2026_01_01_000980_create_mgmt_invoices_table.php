<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mgmt_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('influencer_id')->constrained('influencers')->cascadeOnDelete();
            $t->string('number', 40);
            $t->string('client_name');
            $t->string('client_gstin', 20)->nullable();
            $t->text('client_address')->nullable();
            $t->json('items');
            $t->unsignedInteger('subtotal')->default(0);
            $t->decimal('tax_percent', 5, 2)->default(0);
            $t->unsignedInteger('tax')->default(0);
            $t->unsignedInteger('total')->default(0);
            $t->string('status', 20)->default('draft');
            $t->date('due_date')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mgmt_invoices');
    }
};
