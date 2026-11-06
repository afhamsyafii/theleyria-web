<dialog x-ref="lightbox" class="gallery-dialog" aria-labelledby="gallery-caption" @close="close()" @keydown.window="if ($refs.lightbox.open) { if ($event.key === 'ArrowRight') next(1); if ($event.key === 'ArrowLeft') next(-1); }" @touchstart.passive="touchX = $event.changedTouches[0].screenX" @touchend.passive="if (Math.abs($event.changedTouches[0].screenX - touchX) > 50) next($event.changedTouches[0].screenX < touchX ? 1 : -1)">
<div class="gallery-toolbar">
<button type="button" @click="next(-1)">Previous</button>
<button type="button" @click="zoom = !zoom" :aria-pressed="zoom">Zoom</button>
<button type="button" @click="next(1)">Next</button>
<button type="button" @click="$refs.lightbox.close()">Close</button>
</div>
<div class="gallery-stage" :class="{'is-zoomed':zoom}">
<img :src="images[index]?.src" :alt="images[index]?.alt" :class="{'is-zoomed':zoom}">
</div>
<p id="gallery-caption" class="p-5 text-center" aria-live="polite" x-text="images.length ? (index + 1) + ' / ' + images.length + ' · ' + images[index]?.alt : ''">
</p>
</dialog>
