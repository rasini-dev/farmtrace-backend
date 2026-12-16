<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    protected $guarded = ['id'];
    public static function record(?int $adminId, string $text): void { static::create(['admin_id' => $adminId, 'text' => mb_substr($text, 0, 500)]); }
}
