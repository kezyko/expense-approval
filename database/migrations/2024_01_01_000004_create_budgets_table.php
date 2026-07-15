<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->decimal('used_amount', 15, 2)->default(0);
            $table->year('period_year');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['category_id', 'period_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
