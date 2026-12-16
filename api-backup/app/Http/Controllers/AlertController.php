<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class AlertController extends Controller {
    public function index(Request $r) { return $r->user()->alerts()->latest()->limit(30)->get(); }
    public function read(Request $r) { $r->user()->alerts()->whereNull('read_at')->update(['read_at' => now()]); return response()->noContent(); }
}
