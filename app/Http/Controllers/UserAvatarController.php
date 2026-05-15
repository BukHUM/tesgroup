<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class UserAvatarController extends Controller
{
    /**
     * ส่งไฟล์รูปจาก storage/app/public โดยตรง — ใช้เมื่อ production ไม่มี symlink public/storage
     */
    public function show(User $user): Response
    {
        $rel = $user->user_img;
        if (! is_string($rel) || trim($rel) === '') {
            abort(404);
        }
        $rel = trim($rel);
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (! str_starts_with($rel, 'user_avatars/'.$user->id.'/')) {
            abort(404);
        }
        if (! $disk->exists($rel)) {
            abort(404);
        }

        return $disk->response($rel, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
