<?php

return [
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],
    // Three isolated guards (separate session keys): brand/user, creator, admin.
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        'influencer' => ['driver' => 'session', 'provider' => 'influencers'],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],
    'providers' => [
        'users' => ['driver' => 'eloquent', 'model' => App\Models\User::class],
        'influencers' => ['driver' => 'eloquent', 'model' => App\Models\Influencer::class],
        'admins' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],
    'passwords' => [
        'users' => ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60],
        'influencers' => ['provider' => 'influencers', 'table' => 'creator_password_reset_tokens', 'expire' => 60, 'throttle' => 60],
    ],
    'password_timeout' => 10800,
];
