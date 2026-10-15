<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Deploy environment label (แสดงบน UI)
    |--------------------------------------------------------------------------
    |
    | ใช้เมื่อ APP_ENV=production แต่เซิร์ฟเวอร์จริงเป็น staging/UAT
    | เช่น DEPLOY_ENV_LABEL=staging
    |
    */
    'env_label' => env('DEPLOY_ENV_LABEL'),

    /*
    |--------------------------------------------------------------------------
    | Prefer working-tree HEAD for Source Code badge
    |--------------------------------------------------------------------------
    |
    | When true, badge reads branch/commit from .git files (no `git` process).
    | If storage/app/deploy.json is stale after `git pull`, the badge still
    | follows the checkout. Set false only for special packaging without .git.
    |
    */
    'prefer_working_tree_head' => (bool) env('DEPLOY_PREFER_WORKING_TREE_HEAD', true),

    /*
    |--------------------------------------------------------------------------
    | Git / deploy metadata fallbacks (web-safe)
    |--------------------------------------------------------------------------
    |
    | Prefer storage/app/deploy.json written at deploy time. These env keys are
    | read only when the manifest is missing — never shell out to git on web requests.
    |
    */
    'git' => [
        'branch' => env('DEPLOY_GIT_BRANCH', ''),
        'commit' => env('DEPLOY_GIT_COMMIT', ''),
        'commit_short' => env('DEPLOY_GIT_COMMIT_SHORT', ''),
        'commit_message' => env('DEPLOY_GIT_COMMIT_MESSAGE', ''),
        'committed_at' => env('DEPLOY_GIT_COMMITTED_AT'),
        'deployed_at' => env('DEPLOY_GIT_DEPLOYED_AT'),
    ],

];
