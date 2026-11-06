export function registerMediaLibrary(Alpine) {
    Alpine.data('mediaUpload', () => ({
        files: [], busy: false, progress: 0, message: '', dragging: false,
        choose(files) {
            if (this.busy) return;
            this.files.forEach(item => URL.revokeObjectURL(item.url));
            this.files = []; this.message = '';
            const incoming = Array.from(files);
            if (incoming.length > 8 || incoming.some(file => file.size > 20 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) {
                this.message = 'Choose up to 8 JPEG, PNG or WebP files, each no larger than 20 MB.';
                return;
            }
            this.files = incoming.map(file => ({ file, name: file.name, url: URL.createObjectURL(file) }));
        },
        upload(form) {
            if (this.busy || !this.files.length) return;
            const body = new FormData(form); body.delete('images[]');
            this.files.forEach(item => body.append('images[]', item.file));
            const xhr = new XMLHttpRequest();
            this.busy = true; this.progress = 0; this.message = '';
            xhr.open('POST', form.action); xhr.setRequestHeader('Accept', 'application/json');
            xhr.upload.onprogress = event => { if (event.lengthComputable) this.progress = Math.round(event.loaded / event.total * 100); };
            xhr.onload = () => {
                this.busy = false;
                let result; try { result = JSON.parse(xhr.responseText); } catch { result = {}; }
                if (xhr.status === 201) { this.message = result.message; window.location.reload(); }
                else this.message = Object.values(result.errors || {}).flat().join(' ') || 'Upload failed. Check size limits and your session, then retry.';
            };
            xhr.onerror = () => { this.busy = false; this.message = 'Network error. Your selection is retained; please retry.'; };
            xhr.send(body);
        },
        destroy() { this.files.forEach(item => URL.revokeObjectURL(item.url)); },
    }));
    Alpine.data('unsavedMediaForm', () => ({
        dirty: false,
        init() { this.guard = event => { if (this.dirty) { event.preventDefault(); event.returnValue = ''; } }; window.addEventListener('beforeunload', this.guard); },
        destroy() { window.removeEventListener('beforeunload', this.guard); },
    }));
    Alpine.data('mediaPicker', (options = {}) => ({
        approvedOnly: options.approvedOnly || false,
        items: [], selected: [], search: '', page: 1, lastPage: 1, busy: false, message: '',
        init() { this.load(1); },
        async load(page) {
            this.busy = true; this.message = 'Loading images…';
            try {
                const url = new URL('/admin/media', window.location.origin);
                if (this.approvedOnly) url.searchParams.set('filter', 'approved');
                url.searchParams.set('search', this.search); url.searchParams.set('page', page);
                const response = await fetch(url, {headers: {Accept:'application/json'}, credentials:'same-origin'});
                if (!response.ok) throw Error();
                const result = await response.json(); this.items = result.data; this.page = result.pagination.current_page; this.lastPage = result.pagination.last_page;
                this.message = this.items.length ? '' : 'No matching photographs.';
            } catch { this.message = 'The library could not be loaded. Check your session and try again.'; }
            finally { this.busy = false; }
        },
        async choose() {
            if (!this.selected.length || this.selected.length > 50 || this.busy) { this.message = 'Select between 1 and 50 images.'; return; }
            this.busy = true;
            try {
                const url = new URL('/admin/media/selection', window.location.origin);
                this.selected.forEach(id => url.searchParams.append('ids[]', id));
                const response = await fetch(url, {headers:{Accept:'application/json'}, credentials:'same-origin'});
                if (!response.ok) throw Error();
                const result = await response.json();
                window.dispatchEvent(new CustomEvent('media-selected', {detail:{picker:this.$el.closest('dialog').id, items:result.data}}));
                this.$el.closest('dialog').close();
            } catch { this.message = 'Some images may have been removed. Search again and retry selection.'; }
            finally { this.busy = false; }
        },
    }));
}
