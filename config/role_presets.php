<?php

// Ready-made staff roles. Superadmin → Staff & roles → "Add from template" creates/refreshes them;
// after that each role is fully editable (tick/untick any module). The owner (superadmin) always has everything.
return [
    'hr' => ['name' => 'HR', 'icon' => 'people-roof', 'about' => 'Hires and manages the team: creator & brand onboarding, verification queue, waitlist, help articles.',
        'permissions' => ['analytics.view', 'creators.view', 'creators.edit', 'brands.view', 'verification.view', 'verification.decide', 'growth.view', 'support.view', 'help.edit', 'forms.view']],
    'sales' => ['name' => 'Sales', 'icon' => 'handshake', 'about' => 'Brings brands on board: brands, bookings (view), waitlist & invites, coupons/offers, ads, enquiry forms.',
        'permissions' => ['analytics.view', 'brands.view', 'brands.edit', 'creators.view', 'bookings.view', 'growth.view', 'growth.edit', 'ads.view', 'ads.approve', 'forms.view', 'plans.view', 'showcase.edit']],
    'developer' => ['name' => 'Developer', 'icon' => 'code', 'about' => 'Keeps the site running: Site Doctor, fixes, updates, integrations, settings, API keys. No money or people data.',
        'permissions' => ['maintenance.view', 'maintenance.run', 'maintenance.update', 'system.view', 'system.edit', 'settings.view', 'settings.edit', 'emails.view', 'emails.send', 'translations.edit', 'appearance.edit']],
    'seo' => ['name' => 'SEO', 'icon' => 'magnifying-glass-chart', 'about' => 'Rankings & content: SEO, redirects, robots/llms, blog, pages, translations, analytics.',
        'permissions' => ['analytics.view', 'seo.view', 'seo.edit', 'blog.view', 'blog.edit', 'cms.view', 'cms.edit', 'translations.edit', 'maintenance.view', 'showcase.edit']],
    'content' => ['name' => 'Content editor', 'icon' => 'pen-nib', 'about' => 'Website pages, menus, media, blog and help centre.',
        'permissions' => ['analytics.view', 'cms.view', 'cms.edit', 'blog.view', 'blog.edit', 'seo.view', 'translations.edit', 'help.edit', 'showcase.edit']],
    'marketing' => ['name' => 'Marketing', 'icon' => 'bullhorn', 'about' => 'Campaigns & growth: offers, coupons, referrals, ads, blog, email/notification templates.',
        'permissions' => ['analytics.view', 'growth.view', 'growth.edit', 'ads.view', 'ads.edit', 'ads.approve', 'blog.view', 'blog.edit', 'templates.edit', 'emails.view', 'emails.send', 'seo.view', 'showcase.edit']],
    'support' => ['name' => 'Support', 'icon' => 'headset', 'about' => 'Answers users: tickets, bookings & disputes (view), creators/brands (view), forms.',
        'permissions' => ['support.view', 'support.reply', 'bookings.view', 'disputes.view', 'creators.view', 'brands.view', 'forms.view', 'help.edit', 'emails.view']],
    'moderator' => ['name' => 'Moderator', 'icon' => 'shield-halved', 'about' => 'Trust & safety: strikes, appeals, reports, reviews, verification, ad approval.',
        'permissions' => ['analytics.view', 'creators.view', 'creators.edit', 'brands.view', 'verification.view', 'verification.decide', 'trust.view', 'trust.act', 'reviews.edit', 'ads.view', 'ads.approve', 'bookings.view']],
    'finance' => ['name' => 'Finance', 'icon' => 'indian-rupee-sign', 'about' => 'Money: payments, payouts, ledger, refunds, disputes, plans & commission.',
        'permissions' => ['analytics.view', 'finance.view', 'finance.act', 'bookings.view', 'bookings.edit', 'disputes.view', 'disputes.decide', 'plans.view', 'pricing.edit']],
    'operations' => ['name' => 'Operations', 'icon' => 'list-check', 'about' => 'Day-to-day marketplace: bookings, disputes, cities & categories, verification, support.',
        'permissions' => ['analytics.view', 'bookings.view', 'bookings.edit', 'disputes.view', 'disputes.decide', 'catalog.edit', 'creators.view', 'brands.view', 'verification.view', 'verification.decide', 'support.view', 'support.reply']],
];
