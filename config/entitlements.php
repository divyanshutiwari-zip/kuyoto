<?php

// Plan entitlement catalogue (Superadmin → Plans). type: bool | int (−1 = unlimited) | percent
return [
    'creator' => [
        'tool.access' => ['Management tool', 'bool'],
        'tool.modules' => ['Tool modules (comma list or *)', 'text'],
        'portfolio.items' => ['Portfolio items', 'int'],
        'rate_cards' => ['Rate cards', 'int'],
        'campaign.apply_per_month' => ['Campaign applications / month', 'int'],
        'ai.requests_per_month' => ['AI captions & ideas / month', 'int'],
        'ads.monthly_credits' => ['Free ad credits / month (₹)', 'int'],
        'commission_discount' => ['Commission discount (percentage points)', 'percent'],
        'badge.pro' => ['“Pro” badge', 'bool'],
        'mediakit.custom' => ['Custom media kit', 'bool'],
        'analytics.advanced' => ['Advanced analytics', 'bool'],
        'priority_support' => ['Priority support', 'bool'],
    ],
    'brand' => [
        'brand.bookings_per_month' => ['Bookings / month', 'int'],
        'shortlists' => ['Shortlists', 'int'],
        'saved_searches' => ['Saved searches with alerts', 'int'],
        'campaigns.active' => ['Active open campaigns', 'int'],
        'compare.max' => ['Compare creators side by side', 'int'],
        'ai.requests_per_month' => ['AI match / month', 'int'],
        'ads.monthly_credits' => ['Free ad credits / month (₹)', 'int'],
        'markup_discount' => ['Markup discount (percentage points)', 'percent'],
        'chat.before_booking' => ['Chat before booking', 'bool'],
        'team.seats' => ['Team seats', 'int'],
        'priority_support' => ['Priority support', 'bool'],
    ],
];
