@props(['journal'=>false])
<h2 class="mt-8">Editorial blocks</h2>
<p>Arrange editorial content with controlled text and photography. Every block uses schema version 1. Photographs retain their aspect ratios.</p>
<div class="admin-actions">
<label>New block type<select x-model="newType">
<template x-for="(label,type) in types" :key="type">
<option :value="type" x-text="label">
</option>
</template>
</select>
</label>
<button class="admin-button secondary" type="button" @click="add()" :disabled="blocks.length>=50">Add block</button>
<a target="_blank" rel="noopener" href="{{ route('admin.media.index') }}">Upload / approve media ↗</a>
</div>
<input type="hidden" name="blocks" :value="serialize()">
<ol class="story-builder">
<template x-for="(block,index) in blocks" :key="block._key">
<li class="story-block-editor" draggable="false" @dragover.prevent @drop.prevent.stop="dropBlock(index,$event)">
<h3 x-text="(index+1)+'. '+(types[block.type]||'Unsupported block')">
</h3>
<div class="admin-actions">
<button type="button" draggable="true" class="story-drag-handle" @dragstart.stop="startBlock(index,$event)" @dragend="dragIndex=null" :aria-label="'Drag block '+(index+1)">Drag block</button>
<button type="button" @click="move(index,index-1)" :disabled="index===0" :aria-label="'Move block '+(index+1)+' up'">Up</button>
<button type="button" @click="move(index,index+1)" :disabled="index===blocks.length-1" :aria-label="'Move block '+(index+1)+' down'">Down</button>
<button type="button" @click="duplicate(index)" :disabled="blocks.length>=50">Duplicate block</button>
<button type="button" @click="blocks.splice(index,1);dirty=true">Remove block</button>
</div>
<template x-if="['text','image_text'].includes(block.type)">
<div class="admin-form">
<label>Block heading<input x-model="block.data.heading" maxlength="255">
</label>
<label>Subheading<input x-model="block.data.subheading" maxlength="500">
</label>
<label>Paragraphs<textarea x-model="block.data.text" rows="5" maxlength="12000">
</textarea>
</label>
<label>Optional quote<textarea x-model="block.data.quote" rows="2" maxlength="2000">
</textarea>
</label>
<label>Text alignment<select x-model="block.data.alignment">
<option value="left">Left</option>
<option value="center">Centre</option>
</select>
</label>
</div>
</template>
<template x-if="['image','pair','triple','image_text','gallery'].includes(block.type)">
<div>
<button class="admin-button secondary" type="button" @click="pick('images',index)">Choose block photographs</button>
<ol class="story-image-editor">
<template x-for="(image,imageIndex) in block.data.images" :key="image.media_id">
<li draggable="false" @dragover.prevent @drop.prevent.stop="dropImage(index,imageIndex,$event)">
<img :src="media[image.media_id]?.thumbnail" :alt="media[image.media_id]?.alt_text || 'Selected photograph'">
<label>Photograph caption<textarea x-model="image.caption" maxlength="1000" rows="2">
</textarea>
</label>
<div class="admin-actions">
<button type="button" draggable="true" class="story-drag-handle" @dragstart.stop="startImage(index,imageIndex,$event)" @dragend="imageDrag=null">Drag photograph</button>
<button type="button" @click="moveImage(index,imageIndex,imageIndex-1)" :disabled="imageIndex===0">Image up</button>
<button type="button" @click="moveImage(index,imageIndex,imageIndex+1)" :disabled="imageIndex===block.data.images.length-1">Image down</button>
<button type="button" @click="block.data.images.splice(imageIndex,1);dirty=true">Remove photograph</button>
</div>
</li>
</template>
</ol>
</div>
</template>
<template x-if="block.type==='pair'">
<label>Composition<select x-model="block.data.layout">
<option value="balanced">Balanced</option>
<option value="asymmetric">Asymmetric</option>
</select>
</label>
</template>
<template x-if="block.type==='image_text'">
<div class="admin-form">
<label>Image position<select x-model="block.data.layout">
<option value="image_left">Image left</option>
<option value="image_right">Image right</option>
</select>
</label>
<label>CTA label<input x-model="block.data.cta_label" maxlength="80">
</label>
<label>CTA destination<select x-model="block.data.cta_path">
<option value="">No CTA</option>
<option value="/contact">Contact</option>
<option value="/portfolio">Portfolio</option>
<option value="/stories">Stories</option>
<option value="/services">Services</option>
<option value="/packages">Packages</option>
<option value="/experience">Experience</option>
</select>
</label>
</div>
</template>
<template x-if="block.type==='video'">
<div class="admin-form">
<label>YouTube / Vimeo URL<input x-model="block.data.video_url" maxlength="500" type="url">
</label>
<label>Film caption<input x-model="block.data.caption" maxlength="1000">
</label>
<button type="button" class="admin-button secondary" @click="pick('poster',index)">Choose film poster</button>
<template x-if="block.data.poster_id">
<div>
<img class="portfolio-selected" :src="media[block.data.poster_id]?.thumbnail" :alt="media[block.data.poster_id]?.alt_text">
<button type="button" @click="block.data.poster_id=null;dirty=true">Remove poster</button>
</div>
</template>
</div>
</template>
<template x-if="block.type==='quote'">
<div class="admin-form">
<label>Story highlight<textarea x-model="block.data.quote" maxlength="2000" rows="4">
</textarea>
</label>
<label>Attribution (optional)<input x-model="block.data.attribution" maxlength="255">
</label>
</div>
</template>
<template x-if="block.type==='divider'">
<label>Divider spacing<select x-model="block.data.spacing">
<option value="compact">Compact</option>
<option value="normal">Normal</option>
<option value="generous">Generous</option>
</select>
</label>
</template>
@if($journal)
<template x-if="block.type==='rich_text'"><div class="admin-form">
<label>Rich text heading<input x-model="block.data.heading" maxlength="255"></label>
<label>Rich text (Markdown)<textarea x-model="block.data.markdown" rows="7" maxlength="12000"></textarea></label>
<p>Use **bold**, *emphasis*, paragraphs and lists. Links may use public index paths such as /contact or /journal. Use an Internal content link block for specific published content. HTML and external links are rejected.</p>
<label>Rich text alignment<select x-model="block.data.alignment"><option value="left">Left</option><option value="center">Centre</option></select></label>
</div></template>
<template x-if="block.type==='list'"><div class="admin-form">
<label>List heading<input x-model="block.data.heading" maxlength="255"></label>
<label>List style<select x-model="block.data.style"><option value="bullet">Bullet</option><option value="numbered">Numbered</option></select></label>
<template x-for="(item,itemIndex) in block.data.items" :key="itemIndex"><div class="admin-form"><label :for="'journal-list-'+block._key+'-'+itemIndex">List item <span x-text="itemIndex+1"></span></label><input :id="'journal-list-'+block._key+'-'+itemIndex" x-model="block.data.items[itemIndex]" maxlength="500"><div class="admin-actions"><button type="button" @click="block.data.items.splice(itemIndex,1);dirty=true">Remove item</button><button type="button" :disabled="itemIndex===0" @click="block.data.items.splice(itemIndex-1,0,block.data.items.splice(itemIndex,1)[0]);dirty=true">Move item up</button></div></div></template>
<button type="button" @click="block.data.items.push('');dirty=true" :disabled="block.data.items.length>=40">Add list item</button>
</div></template>
<template x-if="block.type==='link'"><div class="admin-form">
<label>Internal link label<input x-model="block.data.label" maxlength="255"></label>
<label>Published content destination<select :value="linkValue(block)" @change="setLink(block,$event.target.value)"><option value="">Choose content</option><template x-for="(label,value) in targetChoices" :key="value"><option :value="value" x-text="label"></option></template></select></label>
<p>Unavailable targets and their link labels are omitted publicly.</p>
</div></template>
@endif
</li>
</template>
</ol>
<p x-show="!blocks.length">No blocks yet. Add a text section or photograph to begin.</p>
