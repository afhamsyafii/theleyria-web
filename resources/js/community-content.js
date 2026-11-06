export function registerCommunityContent(Alpine) {
    Alpine.data('communityForm', (initial = {}) => ({
        dirty: false, media: initial.media || {}, client: initial.client || null, cover: initial.cover || null, target: null,
        init() { this.guard = event => { if (this.dirty) { event.preventDefault(); event.returnValue = ''; } }; window.addEventListener('beforeunload', this.guard); },
        destroy() { window.removeEventListener('beforeunload', this.guard); },
        pick(target) { this.target = target; document.getElementById('testimonial-media-picker').showModal(); },
        receive(detail) {
            if (detail.picker !== 'testimonial-media-picker' || !['client', 'cover'].includes(this.target)) return;
            for (const item of detail.items) this.media[item.id] = item;
            this[this.target] = detail.items[0]?.id || null; this.target = null; this.dirty = true;
        },
    }));
    Alpine.data('contentOrder', initial => ({
        records: initial, dirty: false,
        init() { this.guard = event => { if (this.dirty) { event.preventDefault(); event.returnValue = ''; } }; window.addEventListener('beforeunload', this.guard); },
        destroy() { window.removeEventListener('beforeunload', this.guard); },
        move(from, to) { if (!Number.isInteger(from) || !Number.isInteger(to) || from < 0 || from >= this.records.length || to < 0 || to >= this.records.length || from === to) return; this.records.splice(to, 0, this.records.splice(from, 1)[0]); this.dirty = true; },
        start(index, event) { event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', 'community-order:' + index); },
        drop(index, event) { const value = event.dataTransfer.getData('text/plain'); if (value.startsWith('community-order:')) this.move(Number(value.split(':')[1]), index); },
        serialize() { return JSON.stringify(this.records.map(({id, version}) => ({id, version}))); },
    }));
}
