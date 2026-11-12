<?php

namespace App\Services;

use Illuminate\Support\Facades\Gate;

class AdminNavigation
{
    public function groups(): array
    {
        $groups = [];
        foreach (collect(config('admin-navigation'))->sortBy('order') as $id => $group) {
            $items = [];
            foreach (collect($group['items'])->sortBy('order') as $item) {
                if (! Gate::allows($item['gate'])) {
                    continue;
                }
                $active = request()->routeIs(...$item['active']);
                foreach ($item['parameters'] ?? [] as $key => $value) {
                    $active = $active && request()->route($key) === $value;
                }
                $items[] = [...$item, 'url' => route($item['route'], $item['parameters'] ?? []), 'active' => $active];
            }
            if ($items) {
                $groups[] = ['id' => $id, 'label' => $group['label'], 'items' => $items, 'active' => collect($items)->contains('active', true)];
            }
        }

        return $groups;
    }
}
