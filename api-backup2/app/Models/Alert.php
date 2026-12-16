<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Alert extends Model {
    protected $guarded = ['id'];
    public static function to(int $userId, string $text): void { static::create(['user_id' => $userId, 'text' => $text]); }
}
