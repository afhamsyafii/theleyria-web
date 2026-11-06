export function registerOfferingEditor(Alpine) {
    Alpine.data('offeringEditor', initial => ({
        gallery: [], lists: {}, newItems: {}, media: initial.media || {}, cover: initial.cover,
        dirty: false, target: null,
        init() {
            this.gallery = (Array.isArray(initial.gallery) ? initial.gallery : []).filter(item => item && Number.isInteger(Number(item.media_id))).map(item => ({media_id: Number(item.media_id), caption: typeof item.caption === 'string' ? item.caption : ''}));
            for (const group of ['features', 'inclusions', 'deliverables', 'exclusions']) {
                this.lists[group] = (Array.isArray(initial.lists?.[group]) ? initial.lists[group] : []).filter(value => typeof value === 'string');
                this.newItems[group] = '';
            }
            this.guard = event => { if (this.dirty) { event.preventDefault(); event.returnValue = ''; } };
            window.addEventListener('beforeunload', this.guard);
        },
        destroy() { window.removeEventListener('beforeunload', this.guard); },
        pick(target) { this.target = target; document.getElementById('offering-media-picker').showModal(); },
        receive(detail) {
            if (detail.picker !== 'offering-media-picker' || !this.target) return;
            for (const item of detail.items) this.media[item.id] = item;
            if (this.target === 'cover') this.cover = detail.items[0]?.id || null;
            else for (const item of detail.items) if (this.gallery.length < 100 && !this.gallery.some(image => image.media_id === item.id)) this.gallery.push({media_id: item.id, caption: ''});
            this.target = null; this.dirty = true;
        },
        move(items, from, to) {
            if (!Number.isInteger(from) || !Number.isInteger(to) || from < 0 || from >= items.length || to < 0 || to >= items.length || from === to) return;
            items.splice(to, 0, items.splice(from, 1)[0]); this.dirty = true;
        },
        start(index, event) { event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', 'offering-image:' + index); },
        drop(index, event) { const value = event.dataTransfer.getData('text/plain'); if (value.startsWith('offering-image:')) this.move(this.gallery, Number(value.split(':')[1]), index); },
        addItem(group) { const value = this.newItems[group].trim(); if (value && this.lists[group].length < 40) { this.lists[group].push(value); this.newItems[group] = ''; this.dirty = true; } },
    }));
}
