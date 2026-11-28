<?php

namespace App\Admin;

/** All generic admin resources. Add a class here and it appears in the admin sidebar + Cmd+K automatically. */
class Registry
{
    public const RESOURCES = [
        Resources\LocationResource::class, Resources\CategoryResource::class, Resources\CommissionRuleResource::class,
        Resources\CouponResource::class, Resources\OfferResource::class, Resources\AffiliateResource::class, Resources\ReferralResource::class,
        Resources\AdSlotResource::class, Resources\SponsoredPackageResource::class,
        Resources\BlogCategoryResource::class, Resources\BlogTagResource::class, Resources\AuthorResource::class, Resources\CommentResource::class,
        Resources\FormResource::class, Resources\FormSubmissionResource::class,
        Resources\RedirectResource::class, Resources\NotFoundResource::class,
        Resources\NotificationTemplateResource::class, Resources\HelpArticleResource::class, Resources\LessonResource::class, Resources\GiftCardResource::class, Resources\ReferralContestResource::class, Resources\EventResource::class, Resources\EventTicketResource::class,
        Resources\ReviewResource::class, Resources\BlacklistResource::class,
        Resources\PaymentResource::class, Resources\RefundResource::class, Resources\InvoiceResource::class,
        Resources\WebhookResource::class, Resources\AuditLogResource::class,
    ];

    public static function find(string $slug): ?Resource
    {
        foreach (self::RESOURCES as $c) {
            if ($c::slug() === $slug) {
                return new $c;
            }
        }

        return null;
    }

    /** Sidebar entries the given admin may see. */
    public static function nav(object $admin): array
    {
        return collect(self::RESOURCES)->filter(fn ($c) => collect($c::viewAbility())->contains(fn ($a) => $admin->allows($a)))
            ->map(fn ($c) => ['slug' => $c::slug(), 'label' => $c::$label, 'icon' => $c::$icon, 'group' => $c::$group])->values()->all();
    }
}
