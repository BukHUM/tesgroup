<?php
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;

echo "Users in database:\n";
$users = User::all(['id', 'uname', 'full_name', 'inactive']);
foreach ($users as $user) {
    echo "ID: {$user->id}, Username: {$user->uname}, Name: {$user->full_name}, Active: " . ($user->inactive == 0 ? 'Yes' : 'No') . "\n";
}
?>
