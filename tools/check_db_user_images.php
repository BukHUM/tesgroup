<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Storage;

$total = User::count();
$withImg = User::whereNotNull('user_img')->where('user_img', '!=', '')->count();
$newFmt = User::where('user_img', 'like', 'user_avatars/%')->count();
$legacy = User::whereNotNull('user_img')
    ->where('user_img', 'not like', 'user_avatars/%')
    ->where('user_img', '!=', '')
    ->count();

echo "DB users: $total, with user_img: $withImg, new format: $newFmt, legacy filename: $legacy\n";

$disk = Storage::disk('public');
$resolved = 0;
$broken = 0;
User::whereNotNull('user_img')->where('user_img', '!=', '')->each(function (User $u) use ($disk, &$resolved, &$broken) {
    if ($u->avatarStorageMeta() !== null) {
        $resolved++;
    } else {
        $broken++;
        if ($broken <= 10) {
            echo "  broken id={$u->id} user_img={$u->user_img}\n";
        }
    }
});
echo "avatarStorageMeta resolved: $resolved, broken: $broken\n";
