<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoryBlockSchema
{
    public const TYPES = ['text', 'image', 'pair', 'triple', 'image_text', 'video', 'quote', 'gallery', 'divider'];

    public function validate(array $blocks): array
    {
        Validator::make(['blocks' => $blocks], ['blocks' => 'array|list|max:50', 'blocks.*' => 'array:type,schema_version,data', 'blocks.*.type' => ['required', Rule::in(self::TYPES)], 'blocks.*.schema_version' => 'required|integer|in:1', 'blocks.*.data' => 'required|array'])->validate();
        $result = [];
        $total = 0;
        foreach ($blocks as $i => $block) {
            $type = $block['type'];
            $rules = [];
            if (in_array($type, ['text', 'image_text'], true)) {
                $rules = ['heading' => 'nullable|string|max:255', 'subheading' => 'nullable|string|max:500', 'text' => 'required_without:data.heading|nullable|string|max:12000', 'quote' => 'nullable|string|max:2000', 'alignment' => ['required', Rule::in(['left', 'center'])]];
            }
            if (in_array($type, ['image', 'pair', 'triple', 'image_text', 'gallery'], true)) {
                $min = match ($type) {
                    'pair' => 2,'triple' => 3,default => 1
                };
                $max = $type === 'gallery' ? 50 : $min;
                $rules += ['images' => "required|array|list|min:$min|max:$max", 'images.*' => 'array:media_id,caption', 'images.*.media_id' => 'required|integer|distinct|exists:media_assets,id', 'images.*.caption' => 'nullable|string|max:1000'];
            }
            if ($type === 'pair') {
                $rules['layout'] = ['required', Rule::in(['balanced', 'asymmetric'])];
            }
            if ($type === 'image_text') {
                $rules['layout'] = ['required', Rule::in(['image_left', 'image_right'])];
                $rules['cta_label'] = 'nullable|string|max:80';
                $rules['cta_path'] = ['nullable', Rule::in(['/contact', '/portfolio', '/stories', '/services', '/packages', '/experience'])];
            }
            if ($type === 'quote') {
                $rules = ['quote' => 'required|string|max:2000', 'attribution' => 'nullable|string|max:255'];
            }
            if ($type === 'divider') {
                $rules = ['spacing' => ['required', Rule::in(['compact', 'normal', 'generous'])]];
            }
            if ($type === 'video') {
                $rules = ['video_url' => 'required|string|max:500', 'poster_id' => 'nullable|integer|exists:media_assets,id', 'caption' => 'nullable|string|max:1000'];
            }
            $keys = collect(array_keys($rules))->filter(fn ($key) => ! str_contains($key, '.'))->implode(',');
            $errors = Validator::make(['data' => $block['data']], ['data' => 'array:'.$keys, ...collect($rules)->mapWithKeys(fn ($rule, $key) => ['data.'.$key => $rule])->all()]);
            if ($errors->fails()) {
                throw ValidationException::withMessages(['blocks.'.$i => 'Block '.($i + 1).': '.implode(' ', $errors->errors()->all())]);
            }
            $data = $errors->validated()['data'];
            if ($type === 'video') {
                $video = StoryVideo::parse($data['video_url']);
                if (! $video) {
                    throw ValidationException::withMessages(['blocks.'.$i => 'Choose a valid HTTPS YouTube or Vimeo URL.']);
                }$data['video_url'] = $video['url'];
            }
            $total += count($data['images'] ?? []);
            if ($total > 200) {
                throw ValidationException::withMessages(['blocks' => 'At most 200 editorial photograph placements are supported.']);
            }
            $result[] = ['type' => $type, 'schema_version' => 1, 'data' => $data];
        }

        return $result;
    }

    public function mediaIds(array $blocks): array
    {
        $ids = [];
        foreach ($blocks as $block) {
            foreach ($block['data']['images'] ?? [] as $image) {
                $ids[] = (int) $image['media_id'];
            }if (! empty($block['data']['poster_id'])) {
                $ids[] = (int) $block['data']['poster_id'];
            }
        }

        return array_values(array_unique($ids));
    }
}
