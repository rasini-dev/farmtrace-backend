<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['farmer', 'retailer', 'admin'])->default('retailer')->index();
            $t->string('phone', 20)->nullable();
            $t->string('business_name')->nullable();
            $t->string('address')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('avatar_path')->nullable();
            $t->enum('status', ['Active', 'Pending', 'Suspended'])->default('Active')->index();
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'business_name', 'address', 'lat', 'lng', 'avatar_path', 'status']));
    }
};
