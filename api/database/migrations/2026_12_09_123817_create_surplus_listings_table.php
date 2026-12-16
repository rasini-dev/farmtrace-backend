<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surplus_listings')) {
            Schema::create('surplus_listings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('farmer_id')->nullable();
                $table->string('product_name')->nullable();
                $table->decimal('quantity', 10, 2)->default(0);
                $table->decimal('price', 10, 2)->nullable();
                $table->integer('quantity_kg')->default(0);
                $table->integer('days_left')->nullable();
                $table->string('status')->default('available');
                $table->unsignedBigInteger('claimed_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surplus_listings');
    }
};
