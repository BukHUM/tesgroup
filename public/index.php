<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
| Blank APP_KEY from the web server (e.g. Apache SetEnv APP_KEY "") is still
| "defined" for Dotenv's immutable repository, so values from .env are ignored
| and requests fail with MissingAppKeyException. Clear empty definitions here
| so .env can supply the real key (same symptom: 500 on POST/login, odd recovery).
*/
foreach (['APP_KEY'] as $envName) {
    $serverEmpty = array_key_exists($envName, $_SERVER)
        && ($_SERVER[$envName] === '' || $_SERVER[$envName] === null);
    $envEmpty = array_key_exists($envName, $_ENV)
        && ($_ENV[$envName] === '' || $_ENV[$envName] === null);
    $getenvVal = getenv($envName);
    $getenvEmpty = $getenvVal !== false && $getenvVal === '';
    if ($serverEmpty || $envEmpty || $getenvEmpty) {
        unset($_SERVER[$envName], $_ENV[$envName]);
        if (function_exists('putenv')) {
            @putenv($envName);
        }
    }
}

/*
| If APP_KEY is still missing, read it straight from .env. Some Windows/Apache
| setups fail to populate Dotenv for the web SAPI even though CLI works, which
| produces MissingAppKeyException on every stateful web request.
*/
if (! function_exists('tesgroup_load_app_key_from_dotenv')) {
    function tesgroup_load_app_key_from_dotenv(string $path): void
    {
        if (! is_readable($path)) {
            return;
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return;
        }
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        foreach (preg_split("/\r\n|\n|\r/", $raw) as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (! str_starts_with($trimmed, 'APP_KEY=')) {
                continue;
            }
            $value = trim(substr($trimmed, strlen('APP_KEY=')));
            if ($value === '') {
                return;
            }
            if (strlen($value) >= 2 && $value[0] === '"' && str_ends_with($value, '"')) {
                $value = stripcslashes(substr($value, 1, -1));
            } elseif (strlen($value) >= 2 && $value[0] === "'" && str_ends_with($value, "'")) {
                $value = substr($value, 1, -1);
            }
            if ($value === '') {
                return;
            }
            $_ENV['APP_KEY'] = $value;
            $_SERVER['APP_KEY'] = $value;
            putenv('APP_KEY='.$value);

            return;
        }
    }
}

$appKeyFromServer = isset($_SERVER['APP_KEY']) ? (string) $_SERVER['APP_KEY'] : '';
if ($appKeyFromServer === '') {
    tesgroup_load_app_key_from_dotenv(__DIR__.'/../.env');
}

/*
| PHP's built-in server (`php artisan serve`) runs with SAPI "cli", so Laravel
| treats HTTP requests as "console". Fruitcake Debugbar then sets isEnabled()
| to false and the DebugbarEnabled middleware returns 404 for /_debugbar/open.
| Real front-controller requests (including the built-in server) always have
| REQUEST_URI; plain `php artisan …` does not.
*/
if (\PHP_SAPI === 'cli' && isset($_SERVER['REQUEST_URI'], $_SERVER['REQUEST_METHOD'])) {
    $_ENV['APP_RUNNING_IN_CONSOLE'] = false;
    $_SERVER['APP_RUNNING_IN_CONSOLE'] = false;
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
