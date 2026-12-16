<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $t) {
            $t->string('batch_code', 30)->nullable()->unique();
            $t->date('harvested_on')->nullable();
            $t->string('fertilizer', 30)->default('Organic');
        });
        Schema::table('batches', function (Blueprint $t) { $t->string('fertilizer', 30)->default('Organic'); });
        Schema::table('orders', function (Blueprint $t) {
            $t->string('request_code', 20)->nullable()->index();
            $t->string('batch_code', 30)->nullable();
            $t->string('payment_method', 20)->default('Cash on Delivery');
            $t->string('payment_status', 30)->default('Unpaid');
            $t->string('payment_ref', 100)->nullable();
            $t->string('dispute_status', 10)->nullable();
            $t->text('dispute_note')->nullable();
            $t->string('driver_name', 80)->nullable();
            $t->string('driver_phone', 20)->nullable();
            $t->string('vehicle_no', 20)->nullable();
            $t->string('eta', 30)->nullable();
            $t->unsignedTinyInteger('rating')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete(); $t->string('text', 500); $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('audit_logs');
        Schema::table('orders', function (Blueprint $t) { $t->dropColumn(['request_code', 'batch_code', 'payment_method', 'payment_status', 'payment_ref', 'dispute_status', 'dispute_note', 'driver_name', 'driver_phone', 'vehicle_no', 'eta', 'rating']); });
        Schema::table('batches', function (Blueprint $t) { $t->dropColumn('fertilizer'); });
        Schema::table('products', function (Blueprint $t) { $t->dropUnique(['batch_code']); $t->dropColumn(['batch_code', 'harvested_on', 'fertilizer']); });
    }
};
