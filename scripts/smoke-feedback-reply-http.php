<?php

/**
 * Smoke test: POST feedback reply ผ่าน HTTP kernel (จำลอง fetch ใน browser)
 * Usage: php scripts/smoke-feedback-reply-http.php [ticket_id]
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\FeedbackTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

$ticketId = (int) ($argv[1] ?? 0);
if ($ticketId < 1) {
    $ticketId = (int) (FeedbackTicket::query()
        ->whereNull('merged_into_id')
        ->where('status', '!=', 'closed')
        ->orderByDesc('id')
        ->value('id') ?? 0);
}

if ($ticketId < 1) {
    fwrite(STDERR, "No open feedback ticket found.\n");
    exit(1);
}

$admin = User::query()
    ->where('inactive', 0)
    ->whereHas('roles', fn ($q) => $q->where('name', 'System Admin')->where('inactive', 0))
    ->orderBy('id')
    ->first() ?? User::query()->where('inactive', 0)->orderBy('id')->first();

if (! $admin) {
    fwrite(STDERR, "No user found.\n");
    exit(1);
}

$ticket = FeedbackTicket::query()->findOrFail($ticketId);
Auth::login($admin);

$replyPath = route('feedback.reply', $ticket, false);
$exit = 0;

// 1) GET ต้องไม่รองรับ
$getRequest = Request::create($replyPath, 'GET');
$getRequest->headers->set('Accept', 'application/json');
$getRequest->headers->set('X-Requested-With', 'XMLHttpRequest');
$getResponse = $app->handle($getRequest);
if ($getResponse->getStatusCode() !== 405) {
    echo "FAIL: GET {$replyPath} expected 405, got {$getResponse->getStatusCode()}\n";
    $exit = 1;
} else {
    echo "OK: GET reply returns 405\n";
}

// 2) POST ต้องสำเร็จ — เปิด session เพื่อ CSRF (เหมือน browser)
$sessionStore = $app->make('session.store');
if (! $sessionStore->isStarted()) {
    $sessionStore->start();
}
$token = $sessionStore->token();

$postRequest = Request::create($replyPath, 'POST', [
    '_token' => $token,
    'status' => $ticket->status,
    'message' => 'smoke test '.now()->format('Y-m-d H:i:s'),
]);
$postRequest->headers->set('Accept', 'application/json');
$postRequest->headers->set('X-Requested-With', 'XMLHttpRequest');
$postRequest->headers->set('X-CSRF-TOKEN', $token);
$postRequest->setLaravelSession($sessionStore);
$postResponse = $app->handle($postRequest);
$postBody = json_decode($postResponse->getContent(), true) ?? [];

if ($postResponse->getStatusCode() !== 200 || empty($postBody['success'])) {
    echo "FAIL: POST reply HTTP {$postResponse->getStatusCode()} — ".($postBody['message'] ?? $postResponse->getContent())."\n";
    $exit = 1;
} else {
    echo "OK: POST reply ticket #{$ticketId} — ".($postBody['message'] ?? 'success')."\n";
}

// 3) หน้า show ต้องมี form action แบบ relative
$showRequest = Request::create(route('feedback.show', $ticket, false), 'GET');
$showResponse = $app->handle($showRequest);
$html = $showResponse->getContent();
$needle = 'action="'.$replyPath.'"';
if (! str_contains($html, $needle)) {
    echo "FAIL: show page missing {$needle}\n";
    $exit = 1;
} else {
    echo "OK: show page form action={$replyPath}\n";
}

exit($exit);
