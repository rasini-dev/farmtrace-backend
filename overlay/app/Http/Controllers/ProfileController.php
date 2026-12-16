<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class ProfileController extends Controller {
    /** Retailer buying preferences (how farmers are ranked, organic only, favourite farms), saved per user. */
    public function preferences(Request $r) {
        $d = $r->validate(['priority' => 'required|in:balanced,price,distance,rating,fresh', 'organicOnly' => 'required|boolean', 'favourites' => 'present|array|max:50', 'favourites.*' => 'string|max:100']);
        $r->user()->update(['preferences' => $d]);
        return $r->user()->fresh()->preferences;
    }
    /** Own profile: name, phone, farm or shop name, district, bank details (farmers), photo. */
    public function update(Request $r) {
        $d = $r->validate(['name' => 'sometimes|string|max:120', 'phone' => 'sometimes|string|max:20', 'business_name' => 'sometimes|string|max:150', 'address' => 'sometimes|string|max:255', 'bank_details' => 'sometimes|nullable|string|max:200',
            'lat' => 'sometimes|nullable|numeric|between:-90,90', 'lng' => 'sometimes|nullable|numeric|between:-180,180', 'avatar' => 'sometimes|nullable']);
        $path = $r->filled('avatar') ? $this->saveImage($r, 'avatar', 'avatars') : null;
        unset($d['avatar']); if ($path) $d['avatar_path'] = $path;
        $r->user()->update($d);
        return $r->user()->fresh();
    }
    public function password(Request $r) {
        $d = $r->validate(['current_password' => 'required|string', 'password' => 'required|string|min:8|confirmed']);
        abort_unless(Hash::check($d['current_password'], $r->user()->password), 422, 'Your current password is wrong.');
        $r->user()->update(['password' => $d['password']]);
        $current = $r->user()->currentAccessToken(); $others = $r->user()->tokens();
        if (isset($current->id)) $others->where('id', '!=', $current->id);
        $others->delete();
        return response()->noContent();
    }
}
