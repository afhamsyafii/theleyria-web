import './bootstrap';
import { registerTrackingConsent } from './tracking-consent';
import { registerJournalEditor } from './journal-editor';

import Alpine from 'alpinejs';
import { registerFaqSearch } from './faq-search';
registerFaqSearch(Alpine);
registerTrackingConsent(Alpine);
import { registerCommunityContent } from './community-content';
registerCommunityContent(Alpine);
import { registerOfferingEditor } from './offering-editor';
registerOfferingEditor(Alpine);
import { registerStoryEditor } from './story-editor';
registerStoryEditor(Alpine);
registerJournalEditor(Alpine);
import { registerPortfolioEditor } from './portfolio-editor';
registerPortfolioEditor(Alpine);
import { registerMediaLibrary } from './media-library';
registerMediaLibrary(Alpine);
import collapse from '@alpinejs/collapse'

Alpine.plugin(collapse)

window.Alpine = Alpine;

Alpine.data('portfolioGallery', () => ({
    images: [], index: 0,
    zoom: false, touchX: 0, trigger: null,
    init() { this.images = Array.from(this.$el.querySelectorAll('.gallery-photo')).map(img => ({src: img.dataset.full || img.currentSrc || img.src, alt: img.alt})); },
    open(index, trigger) { this.index = index; this.zoom = false; this.trigger = trigger; this.$refs.lightbox.showModal(); document.body.style.overflow = 'hidden'; },
    next(direction) { this.index = (this.index + direction + this.images.length) % this.images.length; this.zoom = false; },
    close() { document.body.style.overflow = ''; this.trigger?.focus(); },
}));

Alpine.start();

// Preserve homepage motion when its optional CDN libraries are available.
if (window.Lenis && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    new window.Lenis({ autoRaf: true });
}
if (window.AOS) window.AOS.init();

// Native dialog fallback for browsers without declarative command support.
const mobileMenu = document.getElementById('mobile-menu');
if (mobileMenu && !('commandForElement' in HTMLButtonElement.prototype)) {
    document.querySelectorAll('[commandfor="mobile-menu"]').forEach(button => {
        button.addEventListener('click', () => {
            if (button.getAttribute('command') === 'show-modal') mobileMenu.showModal();
            else mobileMenu.close();
        });
    });
}
if (mobileMenu) {
    const trigger = document.querySelector('[command="show-modal"][commandfor="mobile-menu"]');
    trigger?.setAttribute('aria-controls', 'mobile-menu');
    trigger?.setAttribute('aria-haspopup', 'dialog');
    trigger?.setAttribute('aria-expanded', 'false');
    new MutationObserver(() => trigger?.setAttribute('aria-expanded', String(mobileMenu.open)))
        .observe(mobileMenu, {attributes: true, attributeFilter: ['open']});
}
document.getElementById('form-errors')?.focus();
