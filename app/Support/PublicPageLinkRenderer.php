<?php

namespace App\Support;

use App\Services\SiteContent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

final class PublicPageLinkRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): HtmlElement
    {
        Link::assertInstanceOf($node);
        $attributes = app(SiteContent::class)->internalLinkAttributes($node->getUrl())->getAttributes();
        if (isset($attributes['href']) && $node->getTitle() !== null && $node->getTitle() !== '') {
            $attributes['title'] = $node->getTitle();
        }

        return new HtmlElement('a', $attributes, $childRenderer->renderNodes($node->children()));
    }
}
