<?php

namespace App\Services;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

class FaqAnswer
{
    public const PATHS = ['/about', '/contact', '/faq', '/portfolio', '/stories', '/services', '/packages', '/experience'];

    public function compile(string $source): array
    {
        if (! mb_check_encoding($source, 'UTF-8')) {
            CommunityPublishing::fail('answer', 'Use valid UTF-8 text for the answer.');
        }
        $environment = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 10]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $document = (new MarkdownParser($environment))->parse($source);
        $walker = $document->walker();
        $nodes = 0;
        while ($event = $walker->next()) {
            if (! $event->isEntering()) {
                continue;
            }
            $node = $event->getNode();
            if (++$nodes > 3000 || ! in_array($node::class, [Document::class, Paragraph::class, Text::class, Newline::class, ListBlock::class, ListItem::class, Emphasis::class, Strong::class, Link::class], true)) {
                CommunityPublishing::fail('answer', 'Use paragraphs, lists, emphasis and approved internal index links only. HTML, images, code and embedded content are not accepted.');
            }
            if ($node instanceof Link && ! in_array($node->getUrl(), self::PATHS, true)) {
                CommunityPublishing::fail('answer', 'Answer links must use an approved internal page such as /contact, /services or /packages.');
            }
        }
        $html = (string) (new HtmlRenderer($environment))->renderDocument($document);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return ['html' => $html, 'text' => $text];
    }

    public function render(string $source): string
    {
        return $this->compile($source)['html'];
    }
}
