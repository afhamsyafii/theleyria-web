<?php

use App\Services\AdminNavigation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

it('renders only real allowed groups and resolving destinations for each staff role', function (string $role) {
    $this->actingAs(staffAccount($role));
    $this->get('/admin')->assertOk();
    $groups = app(AdminNavigation::class)->groups();
    $all = [];
    foreach ($groups as $group) {
        expect($group['items'])->not->toBeEmpty();
        foreach ($group['items'] as $item) {
            expect(Route::has($item['route']))->toBeTrue()->and(Gate::allows($item['gate']))->toBeTrue();
            $this->get($item['url'])->assertOk();
            $all[] = $item['id'];
        }
    }
    expect(in_array('users', $all, true))->toBe($role === 'super-admin')
        ->and(in_array('enquiries', $all, true))->toBe($role !== 'editor')
        ->and(in_array('communication-settings', $all, true))->toBe($role === 'super-admin')
        ->and(in_array('email-templates', $all, true))->toBeTrue();
})->with(['super-admin', 'admin', 'editor']);

it('marks exactly the correct category or typed offering route active and auto-expands its group', function (string $url, string $id, string $group) {
    $this->actingAs(staffAccount());
    $html = $this->get($url)->assertOk()->getContent();
    $old = libxml_use_internal_errors(true);
    $dom = new DOMDocument;
    $dom->loadHTML($html);
    libxml_clear_errors();
    libxml_use_internal_errors($old);
    $xpath = new DOMXPath($dom);
    $current = $xpath->query('//nav[@aria-label="Studio navigation"]//a[@aria-current="page"]');
    expect($current->length)->toBe(1)->and($current->item(0)->getAttribute('data-nav-item'))->toBe($id)
        ->and($xpath->query('//details[@data-nav-group="'.$group.'" and @open]')->length)->toBe(1);
})->with([
    ['/admin/portfolio-categories', 'portfolio-categories', 'portfolio-stories'],
    ['/admin/journal-categories', 'journal-categories', 'content'],
    ['/admin/catalog/service/categories', 'service-categories', 'services-pricing'],
    ['/admin/catalog/package', 'packages', 'services-pricing'],
    ['/admin/users/permissions', 'permissions', 'administration'],
]);
