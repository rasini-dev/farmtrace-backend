<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
class AuthController extends Controller {
    public function register(Request $r) {
        $d = $r->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190|unique:users', 'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed', 'role' => 'required|in:farmer,retailer', 'business' => 'required|string|max:150',
            'address' => 'required|string|max:255', 'lat' => 'required_if:role,farmer|nullable|numeric|between:-90,90', 'lng' => 'required_if:role,farmer|nullable|numeric|between:-180,180',
        ]);
        $status = env('REQUIRE_APPROVAL', false) ? 'Pending' : 'Active';
        $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'], 'password' => $d['password'], 'role' => $d['role'], 'business_name' => $d['business'],
            'address' => $d['address'], 'lat' => $d['lat'] ?? null, 'lng' => $d['lng'] ?? null, 'avatar_path' => $this->saveImage($r, 'avatar', 'avatars'), 'status' => $status]);
        if ($status === 'Pending') return response()->json(['message' => 'Registration received. An admin will approve your account before you can log in.', 'user' => $u], 201);
        return response()->json(['token' => $u->createToken('farmtrace')->plainTextToken, 'user' => $u], 201);
    }
    public function login(Request $r) {
        $c = $r->validate(['login' => 'required_without:email|string|max:190', 'email' => 'required_without:login|string|max:190', 'password' => 'required|string']);
        $id = trim($c['login'] ?? $c['email']);
        $u = User::where('email', $id)->orWhere('phone', $id)->first();
        if (!$u || !Hash::check($c['password'], $u->password)) return response()->json(['message' => 'Invalid email or password.'], 422);
        if ($u->status !== 'Active') return response()->json(['message' => 'Your account is ' . strtolower($u->status) . '.'], 403);
        return ['token' => $u->createToken('farmtrace')->plainTextToken, 'user' => $u];
    }
    public function me(Request $r) { return $r->user(); }
    public function logout(Request $r) { $r->user()->currentAccessToken()->delete(); return response()->noContent(); }
}
