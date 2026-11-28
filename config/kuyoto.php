<?php

// Bootstrap-only values. Every business value lives in the `settings` table (Superadmin → Settings).
return [
    'version' => '1.9.0',
    'admin_path' => env('ADMIN_PATH', ''),
    'admin_ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_IP_ALLOWLIST', ''))))),
    'locales' => ['en' => 'English', 'hing' => 'Hinglish', 'hi' => 'हिन्दी', 'bho' => 'भोजपुरी', 'mr' => 'मराठी', 'bn' => 'বাংলা', 'ta' => 'தமிழ்', 'te' => 'తెలుగు', 'gu' => 'ગુજરાતી'], // which ones show is set in Superadmin → Settings → Languages
    'media_disk' => env('MEDIA_DISK', 'public'),
    'media_url' => env('MEDIA_URL'), // optional CDN base for the public disk; empty = same host as the page
    'private_disk' => env('PRIVATE_DISK', 'local'),
    'sms_driver' => env('SMS_DRIVER', 'log'),
    'whatsapp_driver' => env('WHATSAPP_DRIVER', 'log'),
    'ocr_driver' => env('OCR_DRIVER', 'tesseract'),
    'ai_driver' => env('AI_DRIVER', 'none'),
    'search_driver' => env('KUYOTO_SEARCH', 'database'),
];
