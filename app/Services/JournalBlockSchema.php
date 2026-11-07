<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class JournalBlockSchema
{
    public const TYPES = [...StoryBlockSchema::TYPES, 'rich_text', 'list', 'link'];

    public const PATHS = [...FaqAnswer::PATHS, '/journal'];

    public function validate(array $blocks): array
    {
        Validator::make(['blocks' => $blocks], ['blocks' => 'array|list|max:50', 'blocks.*' => 'array:type,schema_version,data', 'blocks.*.type' => ['required', Rule::in(self::TYPES)], 'blocks.*.schema_version' => 'required|integer|in:1', 'blocks.*.data' => 'required|array'])->validate();
        $result = [];
        $photos = 0;
        $characters = 0;
        foreach ($blocks as $i => $block) {
            try {
                if (in_array($block['type'], StoryBlockSchema::TYPES, true)) {
                    $block = app(StoryBlockSchema::class)->validate([$block])[0];
                } else {
                    $rules = match ($block['type']) {
                        'rich_text' => ['heading' => 'nullable|string|max:255', 'markdown' => 'required|string|max:12000', 'alignment' => ['required', Rule::in(['left', 'center'])]],
                        'list' => ['heading' => 'nullable|string|max:255', 'style' => ['required', Rule::in(['bullet', 'numbered'])], 'items' => 'required|array|list|min:1|max:40', 'items.*' => 'required|string|max:500'],
                        'link' => ['label' => 'required|string|max:255', 'target_type' => ['required', Rule::in(JournalTargets::TYPES)], 'target_id' => 'required|integer|min:1'],
                    };
                    $keys = collect(array_keys($rules))->filter(fn ($key) => ! str_contains($key, '.'))->implode(',');
                    $validated = Validator::make(['data' => $block['data']], ['data' => 'array:'.$keys, ...collect($rules)->mapWithKeys(fn ($rule, $key) => ['data.'.$key => $rule])->all()])->validate();
                    $block = ['type' => $block['type'], 'schema_version' => 1, 'data' => $validated['data']];
                }
                $photos += count($block['data']['images'] ?? []);
                $characters += mb_strlen($this->text([$block]));
                if ($photos > 200 || $characters > 100000) {
                    CommunityPublishing::fail('blocks', 'Use at most 200 photograph placements and 100,000 editorial text characters.');
                }
                $result[] = $block;
            } catch (ValidationException $error) {
                throw ValidationException::withMessages(['blocks.'.$i => 'Block '.($i + 1).': '.implode(' ', $error->errors()[array_key_first($error->errors())])]);
            }
        }

        return $result;
    }

    public function mediaIds(array $blocks): array
    {
        return app(StoryBlockSchema::class)->mediaIds($blocks);
    }

    public function text(array $blocks): string
    {
        $parts = [];
        foreach ($blocks as $block) {
            $data = $block['data'];
            if ($block['type'] === 'link') {
                continue;
            }
            foreach (['heading', 'subheading', 'text', 'quote', 'attribution', 'caption'] as $field) {
                if (! empty($data[$field])) {
                    $parts[] = $data[$field];
                }
            }
            if ($block['type'] === 'rich_text') {
                $parts[] = app(SafeEditorialText::class)->compile($data['markdown'], self::PATHS)['text'];
            }
            foreach ($data['items'] ?? [] as $item) {
                $parts[] = $item;
            }
            foreach ($data['images'] ?? [] as $image) {
                if (! empty($image['caption'])) {
                    $parts[] = $image['caption'];
                }
            }
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $parts)));
    }

    public function readingMinutes(string $text): int
    {
        preg_match_all('/[\p{L}\p{N}]+(?:[\x{2019}\x{0027}][\p{L}\p{N}]+)*/u', $text, $words);

        return max(1, (int) ceil(count($words[0]) / 200));
    }
}
