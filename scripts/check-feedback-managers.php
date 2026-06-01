<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Support\FeedbackManagerUserIds;

$emails = ['pairor@gmail.com', 'pavis.k@hotmail.com', 'katesadubn@gmail.com'];

echo 'FeedbackManagerUserIds: '.json_encode(FeedbackManagerUserIds::resolve()).PHP_EOL.PHP_EOL;

foreach ($emails as $email) {
    $u = User::query()->where('email', $email)->first();
    if (! $u) {
        echo "{$email}: NOT FOUND".PHP_EOL;
        continue;
    }
    $u->load(['roles' => fn ($q) => $q->where('inactive', 0)]);
    $inList = in_array((int) $u->id, FeedbackManagerUserIds::resolve(), true);
    echo "{$email} (id={$u->id})".PHP_EOL;
    echo '  roles: '.json_encode($u->roles->pluck('name')->values()->all()).PHP_EOL;
    echo '  isAdmin: '.($u->isAdmin() ? 'yes' : 'no').PHP_EOL;
    echo '  canManageFeedbackTickets: '.($u->canManageFeedbackTickets() ? 'yes' : 'no').PHP_EOL;
    echo '  in manager list: '.($inList ? 'yes' : 'no').PHP_EOL.PHP_EOL;
}
