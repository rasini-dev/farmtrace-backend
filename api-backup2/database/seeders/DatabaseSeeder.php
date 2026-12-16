<?php
namespace Database\Seeders;
use App\Models\{Product, Surplus, User};
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        $pw = 'password123';
        User::create(['name' => 'Admin', 'email' => 'admin@farmtrace.test', 'password' => $pw, 'role' => 'admin', 'phone' => '0700000000', 'business_name' => 'FarmLink']);
        $f = [
            'green' => User::create(['name' => 'Nimal Perera', 'email' => 'farmer3@farmtrace.test', 'password' => $pw, 'role' => 'farmer', 'business_name' => 'Green Farm', 'phone' => '0722223333', 'address' => 'Kandy', 'lat' => 7.12, 'lng' => 80.45]),
            'sunny' => User::create(['name' => 'Kamal Silva', 'email' => 'farmer1@farmtrace.test', 'password' => $pw, 'role' => 'farmer', 'business_name' => 'Sunny Valley Farms', 'phone' => '0711234567', 'address' => 'Kandy', 'lat' => 7.2906, 'lng' => 80.6337]),
            'hill' => User::create(['name' => 'Sunil Fernando', 'email' => 'farmer2@farmtrace.test', 'password' => $pw, 'role' => 'farmer', 'business_name' => 'Hilltop Farms', 'phone' => '0777654321', 'address' => 'Nuwara Eliya', 'lat' => 6.9497, 'lng' => 80.7891]),
        ];
        User::create(['name' => 'Sarah Fernando', 'email' => 'retailer@farmtrace.test', 'password' => $pw, 'role' => 'retailer', 'business_name' => 'Fresh Mart', 'phone' => '0701112223', 'address' => 'Colombo']);
        $harvest = now()->subDay()->toDateString();
        foreach ([['green', 'Tomato', 120, 50, 'Organic'], ['green', 'Carrot', 100, 30, 'Organic'], ['green', 'Beans', 90, 40, 'Organic'], ['green', 'Brinjal', 110, 25, 'Mixed'],
            ['hill', 'Tomato', 125, 40, 'Organic'], ['hill', 'Cabbage', 130, 150, 'Organic'], ['hill', 'Potatoes', 190, 200, 'Chemical (NPK)'],
            ['sunny', 'Carrot', 95, 80, 'Organic'], ['sunny', 'Beans', 95, 65, 'Organic'], ['sunny', 'Cauliflower', 250, 60, 'Mixed'], ['sunny', 'Radish', 120, 60, 'Organic']] as [$who, $name, $price, $stock, $fert])
            Product::list($f[$who], $name, $price, $stock, $fert, $harvest);
        foreach ([['hill', 'Tomato', 18, 1, 90], ['green', 'Beans', 12, 2, 60], ['green', 'Brinjal', 30, 4, 80]] as [$who, $n, $kg, $days, $price])
            Surplus::create(['farmer_id' => $f[$who]->id, 'product_name' => $n, 'quantity_kg' => $kg, 'days_left' => $days, 'price' => $price]);
    }
}
