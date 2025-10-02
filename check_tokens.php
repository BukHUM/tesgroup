<?php
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Personal Access Tokens:\n";
$tokens = DB::table('personal_access_tokens')->get(['id', 'tokenable_id', 'name', 'created_at']);
foreach ($tokens as $token) {
    echo "ID: {$token->id}, User: {$token->tokenable_id}, Name: {$token->name}, Created: {$token->created_at}\n";
}
?>
