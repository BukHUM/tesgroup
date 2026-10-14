<?php

declare(strict_types=1);

/*
| Items of the top-right user menu (<x-user-menu>). Account actions live ONLY here — never in the sidebar.
| "ออกจากระบบ" is always added last by the component (POST /logout with CSRF).
| Items whose route does not exist are hidden, so this works with any auth starter kit.
*/

return [
    ['label' => 'โปรไฟล์', 'icon' => 'user', 'route' => 'profile.edit'],
    ['label' => 'เปลี่ยนรหัสผ่าน', 'icon' => 'key-round', 'route' => 'password.edit'],
    ['label' => 'ความปลอดภัยบัญชี (2FA)', 'icon' => 'shield-check', 'route' => 'two-factor.show'],
];
