<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $t) {
            $t->id(); $t->foreignId('farmer_id')->constrained('users')->cascadeOnDelete();
            $t->string('name'); $t->decimal('price', 8, 2); $t->unsignedInteger('stock'); $t->string('photo_path')->nullable(); $t->timestamps();
            $t->index('name');
        });
        Schema::create('batches', function (Blueprint $t) {
            $t->id(); $t->string('code', 20)->unique(); $t->foreignId('farmer_id')->constrained('users')->cascadeOnDelete();
            $t->string('veg'); $t->unsignedInteger('quantity_kg'); $t->date('harvested_on'); $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->string('code', 20)->nullable()->unique();
            $t->foreignId('retailer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('farmer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('quantity_kg'); $t->decimal('unit_price', 8, 2);
            $t->enum('status', ['Pending', 'Accepted', 'Rejected', 'Shipped', 'Delivered'])->default('Pending')->index();
            $t->timestamps();
        });
        Schema::create('surplus_listings', function (Blueprint $t) {
            $t->id(); $t->foreignId('farmer_id')->constrained('users')->cascadeOnDelete();
            $t->string('product_name'); $t->unsignedInteger('quantity_kg'); $t->unsignedTinyInteger('days_left'); $t->decimal('price', 8, 2);
            $t->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamps();
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id(); $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete(); $t->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $t->text('body'); $t->timestamps(); $t->index(['sender_id', 'receiver_id']);
        });
        Schema::create('alerts', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->string('text'); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void { foreach (['alerts', 'messages', 'surplus_listings', 'orders', 'batches', 'products'] as $t) Schema::dropIfExists($t); }
};
