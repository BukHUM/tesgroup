<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$uname = $argv[1] ?? 'chrysoberyl.me';
$user = App\Models\User::query()->where('uname', $uname)->first();

if ($user === null) {
    echo "user not found: {$uname}\n";
    exit(1);
}

echo "id={$user->id}\n";
echo "user_img={$user->user_img}\n";

$disk = Illuminate\Support\Facades\Storage::disk('public');
$rel = trim((string) $user->user_img);
echo 'file_exists='.($rel !== '' && $disk->exists($rel) ? 'yes' : 'no')."\n";

$meta = $user->avatarStorageMeta();
echo 'avatarStorageMeta='.json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";

if ($meta !== null && $disk->exists($rel)) {
    $signed = Illuminate\Support\Facades\URL::temporarySignedRoute(
        'api.user.avatar',
        now()->addHours(48),
        ['user' => $user->id],
        absolute: true,
    );
    echo "signed_mobile_url={$signed}\n";
}
