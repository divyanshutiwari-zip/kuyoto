<?php

return [
    'razorpay' => ['key' => env('RAZORPAY_KEY_ID'), 'secret' => env('RAZORPAY_KEY_SECRET'), 'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET')],
    'cashfree' => ['app_id' => env('CASHFREE_APP_ID'), 'secret' => env('CASHFREE_SECRET_KEY'), 'webhook_secret' => env('CASHFREE_WEBHOOK_SECRET'), 'env' => env('CASHFREE_ENV', 'sandbox')],
    'msg91' => ['key' => env('MSG91_AUTH_KEY'), 'template' => env('MSG91_OTP_TEMPLATE_ID'), 'sender' => env('MSG91_SENDER', 'KUYOTO')],
    'whatsapp' => ['token' => env('WHATSAPP_TOKEN'), 'phone_id' => env('WHATSAPP_PHONE_ID'), 'verify_token' => env('WHATSAPP_VERIFY_TOKEN'), 'app_secret' => env('WHATSAPP_APP_SECRET')],
    'upigateway' => ['url' => env('UPI_GATEWAY_URL'), 'key' => env('UPI_GATEWAY_KEY'), 'secret' => env('UPI_GATEWAY_SECRET'), 'webhook_secret' => env('UPI_GATEWAY_WEBHOOK_SECRET')],
    'youtube' => ['key' => env('YOUTUBE_API_KEY')],
    'instagram' => ['token' => env('INSTAGRAM_TOKEN'), 'user_id' => env('INSTAGRAM_USER_ID')],
    'kyc' => ['url' => env('KYC_API_URL'), 'key' => env('KYC_API_KEY')],
    'fcm' => ['project_id' => env('FCM_PROJECT_ID'), 'credentials' => env('FCM_CREDENTIALS')],
    'turnstile' => ['site_key' => env('TURNSTILE_SITE_KEY'), 'secret' => env('TURNSTILE_SECRET_KEY')],
    'google' => ['client_id' => env('GOOGLE_CLIENT_ID'), 'client_secret' => env('GOOGLE_CLIENT_SECRET'), 'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback')],
    'google_vision' => ['key' => env('GOOGLE_VISION_KEY')],
    'ai' => ['key' => env('AI_API_KEY'), 'model' => env('AI_MODEL'), 'base_url' => env('AI_BASE_URL')],
];
