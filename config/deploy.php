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

];
