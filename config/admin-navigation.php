<?php

// Fixed server routes/Gates; never an editable database menu or a source of authorisation.
$groups = [
    'dashboard' => ['label' => 'Dashboard', 'items' => [
        ['id' => 'overview', 'label' => 'Overview', 'route' => 'admin.dashboard', 'gate' => 'access-admin', 'active' => ['admin.dashboard']],
    ]],
    'business' => ['label' => 'Business Management', 'items' => [
        ['id' => 'enquiries', 'label' => 'Wedding enquiries', 'route' => 'admin.enquiries', 'gate' => 'manage-business', 'active' => ['admin.enquiries*']],
        ['id' => 'calendar', 'label' => 'Availability calendar', 'route' => 'admin.calendar', 'gate' => 'manage-business', 'active' => ['admin.calendar*']],
    ]],
    'portfolio-stories' => ['label' => 'Portfolio & Stories', 'items' => [
        ['id' => 'portfolio', 'label' => 'Portfolio collections', 'route' => 'admin.portfolio.index', 'gate' => 'manage-portfolio', 'active' => ['admin.portfolio.index', 'admin.portfolio.create', 'admin.portfolio.edit', 'admin.portfolio.preview']],
        ['id' => 'portfolio-categories', 'label' => 'Portfolio categories', 'route' => 'admin.portfolio.categories', 'gate' => 'publish-portfolio', 'active' => ['admin.portfolio.categories*']],
        ['id' => 'stories', 'label' => 'Wedding Stories', 'route' => 'admin.stories.index', 'gate' => 'manage-stories', 'active' => ['admin.stories.index', 'admin.stories.create', 'admin.stories.edit', 'admin.stories.preview']],
        ['id' => 'story-categories', 'label' => 'Story categories', 'route' => 'admin.stories.categories', 'gate' => 'publish-stories', 'active' => ['admin.stories.categories*']],
    ]],
    'services-pricing' => ['label' => 'Services & Pricing', 'items' => [
        ['id' => 'services', 'label' => 'Services', 'route' => 'admin.offerings.index', 'parameters' => ['kind' => 'service'], 'gate' => 'manage-offerings', 'active' => ['admin.offerings.*']],
        ['id' => 'packages', 'label' => 'Packages', 'route' => 'admin.offerings.index', 'parameters' => ['kind' => 'package'], 'gate' => 'manage-offerings', 'active' => ['admin.offerings.*']],
        ['id' => 'service-categories', 'label' => 'Service categories', 'route' => 'admin.offering-categories.index', 'parameters' => ['kind' => 'service'], 'gate' => 'publish-offerings', 'active' => ['admin.offering-categories.*']],
        ['id' => 'package-categories', 'label' => 'Package categories', 'route' => 'admin.offering-categories.index', 'parameters' => ['kind' => 'package'], 'gate' => 'publish-offerings', 'active' => ['admin.offering-categories.*']],
        ['id' => 'addons', 'label' => 'Add-ons', 'route' => 'admin.addons.index', 'gate' => 'publish-offerings', 'active' => ['admin.addons.*']],
    ]],
    'content' => ['label' => 'Content Management', 'items' => [
        ['id' => 'journal', 'label' => 'Journal', 'route' => 'admin.journal.index', 'gate' => 'manage-journal', 'active' => ['admin.journal.index', 'admin.journal.create', 'admin.journal.edit', 'admin.journal.preview']],
        ['id' => 'journal-categories', 'label' => 'Journal categories', 'route' => 'admin.journal.categories.index', 'gate' => 'publish-journal', 'active' => ['admin.journal.categories.*']],
        ['id' => 'testimonials', 'label' => 'Testimonials', 'route' => 'admin.testimonials.index', 'gate' => 'manage-community', 'active' => ['admin.testimonials.*']],
        ['id' => 'faqs', 'label' => 'FAQs', 'route' => 'admin.faqs.index', 'gate' => 'manage-community', 'active' => ['admin.faqs.*']],
        ['id' => 'faq-categories', 'label' => 'FAQ categories', 'route' => 'admin.faq-categories.index', 'gate' => 'publish-community', 'active' => ['admin.faq-categories.*']],
    ]],
    'website' => ['label' => 'Website Management', 'items' => [
        ['id' => 'website-content', 'label' => 'Website Content', 'route' => 'admin.website-content.index', 'gate' => 'manage-site-content', 'active' => ['admin.website-content.*']],
        ['id' => 'website-settings', 'label' => 'Website Settings', 'route' => 'admin.website-settings.index', 'gate' => 'manage-site-settings', 'active' => ['admin.website-settings.*']],
        ['id' => 'media', 'label' => 'Media library', 'route' => 'admin.media.index', 'gate' => 'manage-media', 'active' => ['admin.media.*']],
    ]],
    'communications' => ['label' => 'Communications', 'items' => [
        ['id' => 'communication-history', 'label' => 'Overview & delivery history', 'route' => 'admin.communications.index', 'gate' => 'manage-communications', 'active' => ['admin.communications.index', 'admin.communications.show', 'admin.communications.body', 'admin.communications.compose', 'admin.communications.preview']],
        ['id' => 'email-templates', 'label' => 'Email templates', 'route' => 'admin.communications.templates', 'gate' => 'manage-email-templates', 'active' => ['admin.communications.templates', 'admin.communications.template*']],
        ['id' => 'notifications', 'label' => 'Notifications', 'route' => 'admin.communications.notifications', 'gate' => 'manage-communications', 'active' => ['admin.communications.notifications']],
        ['id' => 'communication-settings', 'label' => 'Communication settings', 'route' => 'admin.communications.settings', 'gate' => 'configure-communications', 'active' => ['admin.communications.settings*']],
    ]],
    'administration' => ['label' => 'Administration', 'items' => [
        ['id' => 'users', 'label' => 'Users', 'route' => 'admin.users.index', 'gate' => 'manage-users', 'active' => ['admin.users.index', 'admin.users.create', 'admin.users.show', 'admin.users.edit']],
        ['id' => 'permissions', 'label' => 'Roles & permissions', 'route' => 'admin.users.permissions', 'gate' => 'manage-users', 'active' => ['admin.users.permissions']],
    ]],
];

foreach (array_keys($groups) as $groupIndex => $groupId) {
    $groups[$groupId]['order'] ??= ($groupIndex + 1) * 10;
    foreach ($groups[$groupId]['items'] as $index => $item) {
        $groups[$groupId]['items'][$index] = ['parent' => $groupId, 'order' => ($index + 1) * 10, 'icon' => null, ...$item];
    }
}

return $groups;
