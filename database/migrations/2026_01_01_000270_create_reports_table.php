<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->string('reporter_type', 20);
            $t->unsignedBigInteger('reporter_id');
            $t->morphs('reportable');
            $t->string('reason');
            $t->text('details')->nullable();
            $t->string('status', 20)->default('open')->index();
            $t->foreignId('handled_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
