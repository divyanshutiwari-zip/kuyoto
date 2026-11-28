<?php

// Canonical staff permission list (module.action). Superadmin bypasses all. Edit roles in Superadmin → Staff & roles.
return [
    'Overview' => ['analytics.view' => 'See dashboards & reports'],
    'Content' => ['cms.view' => 'View pages, menus, media', 'cms.edit' => 'Edit pages, sections, menus, media', 'blog.view' => 'View blog', 'blog.edit' => 'Write & publish blog', 'showcase.edit' => 'Our work: reels, reviews, case studies, client brands',
        'appearance.edit' => 'Themes & branding', 'seo.view' => 'View SEO', 'seo.edit' => 'Edit SEO, robots, llms, redirects', 'translations.edit' => 'Edit translations'],
    'People' => ['creators.view' => 'View creators', 'creators.edit' => 'Edit / suspend / feature creators', 'brands.view' => 'View brands', 'brands.edit' => 'Edit / suspend brands',
        'verification.view' => 'View verification queue', 'verification.decide' => 'Approve / reject verification'],
    'Trust & safety' => ['trust.view' => 'View strikes, appeals, reports', 'trust.act' => 'Decide appeals & reports', 'reviews.edit' => 'Moderate reviews'],
    'Marketplace' => ['bookings.view' => 'View bookings', 'bookings.edit' => 'Cancel / release / refund bookings', 'disputes.view' => 'View disputes', 'disputes.decide' => 'Resolve disputes',
        'catalog.edit' => 'Categories & locations'],
    'Money' => ['finance.view' => 'View finance, payments, ledger', 'finance.act' => 'Approve payouts, adjust wallets', 'plans.view' => 'View plans', 'plans.edit' => 'Edit plans & entitlements',
        'pricing.edit' => 'Commission rules'],
    'Growth' => ['growth.view' => 'Waitlist, referrals, affiliates', 'growth.edit' => 'Coupons, offers, affiliates, waitlist invites', 'ads.view' => 'View ads', 'ads.approve' => 'Approve ads & sponsored posts', 'ads.edit' => 'Ad slots & packages'],
    'Support' => ['support.view' => 'View tickets', 'support.reply' => 'Reply & assign tickets', 'help.edit' => 'Help centre articles', 'forms.view' => 'Form submissions', 'forms.edit' => 'Build forms', 'templates.edit' => 'Notification templates'],
    'Maintenance' => ['maintenance.view' => 'Site Doctor: see health report & error log', 'maintenance.run' => 'Run fixes (clear cache, migrate, rebuild sitemap…)', 'maintenance.update' => 'Check & install updates (also needs owner password)'],
    'Email & alerts' => ['emails.view' => 'See sent-email log', 'emails.send' => 'Send test / broadcast emails'],
    'System' => ['settings.view' => 'View settings', 'settings.edit' => 'Change settings & feature flags', 'system.view' => 'Health, API keys, audit log', 'system.edit' => 'Webhooks & integrations', 'staff.manage' => 'Staff & roles'],
];
