<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
abstract class Controller {
    /** Accepts an uploaded file OR a base64 data URL (what the Next.js frontend sends). Returns a public-disk path. */
    protected function saveImage(Request $r, string $key, string $dir): ?string {
        if ($r->hasFile($key)) { $r->validate([$key => 'image|mimes:jpg,jpeg,png,webp|max:2048']); return $r->file($key)->store($dir, 'public'); }
        $v = $r->input($key);
        if (is_string($v) && preg_match('#^data:image/(png|jpe?g|webp);base64,#', $v, $m)) {
            $bin = base64_decode(substr($v, strpos($v, ',') + 1), true);
            abort_if($bin === false || strlen($bin) > 2_000_000 || !@getimagesizefromstring($bin), 422, 'Invalid or too large image (max 2 MB).');
            $path = $dir . '/' . Str::uuid() . '.' . ($m[1] === 'png' ? 'png' : ($m[1] === 'webp' ? 'webp' : 'jpg'));
            Storage::disk('public')->put($path, $bin); return $path;
        }
        return null;
    }
}
