<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Corporate public site + CMS
    |--------------------------------------------------------------------------
    |
    | กฎ: ถ้า public_prefix ว่าง ต้องตั้ง public_domain คนละโฮสต์กับ WTMS
    | เพื่อไม่ให้ / ของ corporate ทับ dashboard
    |
    */

    'public_domain' => env('CORPORATE_PUBLIC_DOMAIN'),

    'public_prefix' => trim((string) env('CORPORATE_PUBLIC_PREFIX', 'corporate'), '/'),

    'cms_path' => trim((string) env('CORPORATE_CMS_PATH', 'cms'), '/'),

    /** Canonical absolute URL สำหรับ SEO/OG (ถ้าว่าง จะประกอบจาก request/domain+prefix) */
    'url' => env('CORPORATE_URL'),

    'founded_year' => (int) env('CORPORATE_FOUNDED_YEAR', 2004),

    'brand' => [
        'legal_name' => 'Thai Environment System Co., Ltd.',
        'short_name' => 'TES',
        'tagline' => 'Energy for Environment',
    ],

    'contact' => [
        'phone' => env('CORPORATE_CONTACT_PHONE', ''),
        'email' => env('CORPORATE_CONTACT_EMAIL', 'info@thaien.co.th'),
        'line' => env('CORPORATE_CONTACT_LINE', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default public content (overridable จาก CMS → corporate_site_settings)
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'logo_url' => '/assets/corporate/logo.png', // อย่าใช้ /corporate/... — ทับ route หน้าบ้าน
        'search_enabled' => true,
        'hero_poster' => 'assets/corporate/hero-truck.jpg',
        'nav_menu' => [
            ['label' => 'หน้าแรก', 'href' => 'home', 'enabled' => true],
            ['label' => 'เกี่ยวกับเรา', 'href' => 'home#about', 'enabled' => true],
            ['label' => 'บริการ', 'href' => 'home#services', 'enabled' => true],
            ['label' => 'กระบวนการ', 'href' => 'home#process', 'enabled' => true],
            ['label' => 'ข่าวสาร', 'href' => 'news', 'enabled' => true],
            ['label' => 'ติดต่อเรา', 'href' => 'home#contact', 'enabled' => true],
        ],
        'hero' => [
            'eyebrow' => 'Industrial Vitality',
            'title_line1' => 'พันธมิตรด้านการจัดการ',
            'title_line2' => 'มูลฝอยอย่างยั่งยืน',
            'body' => 'ผู้เชี่ยวชาญด้านการเก็บขนและกำจัดมูลฝอยติดเชื้อ (Waste Management Specialist) ด้วยเทคโนโลยีเผาทำลายมาตรฐานยุโรป ระบบ WTMS (E-Manifest) และ GPS Tracking ภายใต้ ISO 9001:2015 / ISO 14001:2015',
            'primary_cta_label' => 'เริ่มต้นกับเรา',
            'primary_cta_href' => 'home#contact',
            'secondary_cta_label' => 'ชมวิดีโอแนะนำ',
            'secondary_cta_href' => 'home#home',
            'video_url' => '',
            'video_poster_path' => null,
            'background_image_path' => null,
            'cert_kicker' => 'รับรองมาตรฐาน',
            'cert_title' => 'ISO 9001 / 14001',
            'cert_body' => 'ระบบบริหารคุณภาพและสิ่งแวดล้อม ตรวจรับรองโดย Intertek',
            'cert_chips' => ['ISO 9001:2015', 'ISO 14001:2015'],
            'show_video' => true,
            'show_cert_card' => true,
        ],
    ],

];
