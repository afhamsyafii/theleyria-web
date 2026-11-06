<?php

namespace App\Services;

use App\Models\JournalArticle;
use App\Models\Offering;
use App\Models\PortfolioCollection;
use App\Models\WeddingStory;

class JournalTargets
{
    public const TYPES = ['service', 'package', 'portfolio', 'story', 'article'];

    public function query(string $kind)
    {
        $model = match ($kind) {
            'service','package' => Offering::class,'portfolio' => PortfolioCollection::class,'story' => WeddingStory::class,'article' => JournalArticle::class,default => throw new \InvalidArgumentException('Unknown related content')
        };
        $q = $model::visible();
        if (in_array($kind, ['service', 'package'], true)) {
            $q->where('kind', $kind);
        }

        return $q;
    }

    public function column(string $kind): string
    {
        return match ($kind) {
            'service','package' => 'offering_id','portfolio' => 'portfolio_collection_id','story' => 'wedding_story_id','article' => 'related_article_id'
        };
    }

    public function selections(array $relations, array $blocks): array
    {
        $out = [];
        foreach ($relations as $i => $relation) {
            $out[] = ['slot' => 'related-'.$i, ...$relation];
        }
        foreach ($blocks as $i => $block) {
            if ($block['type'] === 'link') {
                $out[] = ['slot' => 'block-'.$i, 'kind' => $block['data']['target_type'], 'target_id' => $block['data']['target_id']];
            }
        }

        return $out;
    }
}
