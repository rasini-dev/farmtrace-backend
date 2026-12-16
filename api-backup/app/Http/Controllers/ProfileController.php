<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $r)
    {
        return $r->user();
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'name' => 'sometimes|string|max:120',
            'phone' => 'sometimes|string|max:20',
            'business_name' => 'sometimes|string|max:150',
            'address' => 'sometimes|nullable|string',
            'lat' => 'sometimes|nullable|numeric|between:-90,90',
            'lng' => 'sometimes|nullable|numeric|between:-180,180',
            'avatar' => 'sometimes|nullable',
            'bank_name' => 'sometimes|nullable|string|max:100',
            'bank_branch' => 'sometimes|nullable|string|max:100',
            'account_number' => 'sometimes|nullable|string|max:50',
            'account_name' => 'sometimes|nullable|string|max:150',
        ]);
        $path = $r->filled('avatar') ? $this->saveImage($r, 'avatar', 'avatars') : null;
        unset($d['avatar']);
        if ($path) $d['avatar_path'] = $path;
        $r->user()->update($d);
        return $r->user()->fresh();
    }

    private function saveImage(Request $r, string $field, string $folder): ?string
    {
        $val = $r->input($field);
        if (!$val) return null;

        if (str_starts_with($val, 'data:image')) {
            [$meta, $data] = explode(',', $val, 2);
            $ext = str_contains($meta, 'png') ? 'png' : 'jpg';
            $name = $folder . '/' . uniqid() . '.' . $ext;
            Storage::disk('public')->put($name, base64_decode($data));
            return $name;
        }

        if (str_starts_with($val, 'http')) return $val;
        return null;
    }

    private function destroyAvatar(?string $path): void
    {
        if ($path && !str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}

