<?php

namespace App\Services\Communications;

use App\Services\CommunityPublishing;
use App\Services\SafeEditorialText;
use App\Services\SiteContent;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Mime\Address;

class TemplateRenderer
{
    public function validate(string $key, string $subject, string $body): void
    {
        $spec = config('communication-templates')[$key] ?? null;
        abort_unless($spec, 404);
        Validator::make(compact('subject', 'body'), ['subject' => 'required|string|max:255', 'body' => 'required|string|max:12000'])->validate();
        if (preg_match('/[\r\n\x00-\x1F<>]/u', $subject) || ! mb_check_encoding($subject.$body, 'UTF-8')) {
            CommunityPublishing::fail('subject', 'Use a safe single-line subject.');
        }
        foreach ([$subject, $body] as $text) {
            preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/u', $text, $matches);
            foreach ($matches[1] as $name) {
                if (! in_array($name, $spec['variables'], true)) {
                    CommunityPublishing::fail('body', 'This variable is unavailable for this template.');
                }
            }$remaining = preg_replace('/\{\{\s*([a-z_]+)\s*\}\}/u', '', $text);
            if (str_contains($remaining, '{{') || str_contains($remaining, '}}') || str_contains($text, '{!!') || preg_match('/@(php|include|eval|extends|if|foreach)\b/', $text)) {
                CommunityPublishing::fail('body', 'Use only allowlisted {{variable}} tokens; no template expressions.');
            }
        }
        app(SafeEditorialText::class)->compile($body, SiteContent::PATHS);
    }

    public function render(string $key, string $subject, string $body, array $context): array
    {
        $this->validate($key, $subject, $body);
        $html = app(SafeEditorialText::class)->compile($body, SiteContent::PATHS)['html'];
        $origin = app(MessageContext::class)->origin();
        $html = preg_replace_callback('~href="(/[^"]*)"~', fn ($match) => 'href="'.e($origin.$match[1]).'"', $html);
        $plain = html_entity_decode(strip_tags(preg_replace('~<a href="([^"]+)">(.*?)</a>~s', '$2 ($1)', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $replace = function (string $text, bool $header = false, bool $markup = false) use ($context) {
            return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/u', function ($match) use ($context, $header, $markup) {
                $value = (string) ($context[$match[1]] ?? '');
                if ($header) {
                    return trim(preg_replace('/[\s\x00-\x1F]+/u', ' ', $value));
                }

                return $markup ? nl2br(e($value), false) : $value;
            }, $text);
        };

        return ['subject' => mb_substr($replace($subject, true), 0, 200), 'html' => $replace($html, false, true), 'text' => trim($replace($plain))];
    }

    public static function address(string $value): string
    {
        if (strlen($value) > 254 || preg_match('/[\r\n\x00-\x1F]/', $value) || ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            CommunityPublishing::fail('recipient', 'Use a valid email address without header control characters.');
        }try {
            $address = new Address($value);
        } catch (\Throwable) {
            CommunityPublishing::fail('recipient', 'Use a valid email address.');
        }

        return $address->getAddress();
    }

    public static function mask(string $email): string
    {
        [$local,$host] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).'***@'.$host;
    }
}
