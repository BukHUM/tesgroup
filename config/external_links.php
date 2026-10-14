<?php

declare(strict_types=1);

/*
| Official external pages referenced by <x-ui.hint :links="[...]"> / <x-ui.external-link to="...">.
| Defined once here (DRY) so a changed URL is fixed in one place. HTTPS only.
| Review these links when the provider changes its console.
*/

return [
    // Google
    'google-cloud-credentials' => ['label' => 'Google Cloud Console → Credentials (สร้าง API key / OAuth client)', 'url' => 'https://console.cloud.google.com/apis/credentials'],
    'google-cloud-api-library' => ['label' => 'Google Cloud → API Library (เปิดใช้ API)', 'url' => 'https://console.cloud.google.com/apis/library'],
    'google-oauth-consent' => ['label' => 'Google OAuth consent screen', 'url' => 'https://console.cloud.google.com/apis/credentials/consent'],
    'google-maps-api-key-docs' => ['label' => 'วิธีสร้าง Google Maps API key', 'url' => 'https://developers.google.com/maps/documentation/javascript/get-api-key'],
    'firebase-console' => ['label' => 'Firebase Console', 'url' => 'https://console.firebase.google.com/'],

    // LINE
    'line-developers-console' => ['label' => 'LINE Developers Console', 'url' => 'https://developers.line.biz/console/'],
    'line-messaging-api-docs' => ['label' => 'คู่มือเริ่มต้น LINE Messaging API', 'url' => 'https://developers.line.biz/en/docs/messaging-api/getting-started/'],
    'line-login-docs' => ['label' => 'คู่มือเริ่มต้น LINE Login', 'url' => 'https://developers.line.biz/en/docs/line-login/getting-started/'],
    'line-official-account-manager' => ['label' => 'LINE Official Account Manager', 'url' => 'https://manager.line.biz/'],

    // Two-factor authentication apps
    'google-authenticator-help' => ['label' => 'วิธีใช้ Google Authenticator', 'url' => 'https://support.google.com/accounts/answer/1066447'],
];
