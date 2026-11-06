<?php

namespace App\Services;

class FaqAnswer
{
    public const PATHS = ['/about', '/contact', '/faq', '/portfolio', '/stories', '/services', '/packages', '/experience'];

    public function compile(string $source): array
    {
        return app(SafeEditorialText::class)->compile($source, self::PATHS);
    }

    public function render(string $source): string
    {
        return $this->compile($source)['html'];
    }
}
