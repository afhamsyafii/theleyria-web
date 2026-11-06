@props(['id' => 'media-picker', 'approvedOnly' => false])
<dialog id="{{ $id }}" class="media-picker" aria-labelledby="{{ $id }}-title" x-data="mediaPicker({ approvedOnly: {{ $approvedOnly ? 'true' : 'false' }} })" @close="selected = []">
<div class="picker-toolbar">
<h2 id="{{ $id }}-title">Choose existing photographs</h2>
<button type="button" @click="$el.closest('dialog').close()">Close picker</button>
</div>
<p>Select one or more images. Selection returns reusable IDs; it does not publish or attach images to content.</p>
<form class="admin-filters" @submit.prevent="load(1)">
<label>Search media<input x-model="search" type="search" maxlength="200">
</label>
<button class="admin-button">Search library</button>
</form>
<p role="status" x-text="message">
</p>
<div class="picker-grid">
<template x-for="item in items" :key="item.id">
<label>
<input type="checkbox" :value="String(item.id)" x-model="selected">
<img :src="item.thumbnail" :alt="item.alt_text || item.title" loading="lazy">
<span x-text="item.title">
</span>
</label>
</template>
</div>
<div class="admin-actions">
<button class="admin-button secondary" type="button" :disabled="page <= 1" @click="load(page - 1)">Previous images</button>
<span x-text="page + ' / ' + lastPage">
</span>
<button class="admin-button secondary" type="button" :disabled="page >= lastPage" @click="load(page + 1)">Next images</button>
<button type="button" class="admin-button" :disabled="!selected.length || busy" @click="choose()">Use selected images</button>
</div>
</dialog>
<div x-data="{ chosen: [] }" @media-selected.window="if ($event.detail.picker === {{ Illuminate\Support\Js::from($id) }}) chosen = $event.detail.items">
<p role="status" x-show="chosen.length" x-text="'Selected image references: ' + chosen.map(item => item.id).join(', ')">
</p>
</div>
