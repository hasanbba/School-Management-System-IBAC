<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_fee_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('month');
            $table->decimal('monthly_tuition', 12, 2);
            $table->timestamps();
            $table->unique(['fee_structure_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_fee_overrides');
    }
};
