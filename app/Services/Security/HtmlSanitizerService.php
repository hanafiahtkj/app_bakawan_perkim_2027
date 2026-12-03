<?php

namespace App\Services\Security;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\Storage;

class HtmlSanitizerService
{
    private const FORBIDDEN_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'svg',
        'math',
        'meta',
        'link',
        'base',
    ];

    private const ALLOWED_TAGS = [
        'div',
        'p',
        'br',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'ul',
        'ol',
        'li',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'blockquote',
        'a',
        'img',
        'table',
        'thead',
        'tbody',
        'tr',
        'th',
        'td',
        'hr',
        'span',
        'pre',
        'code',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    public function sanitize(?string $html): string
    {
        $raw = trim((string) ($html ?? ''));
        if ($raw === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="bakawan-sanitizer-root">'.$raw.'</div>';
        $doc->loadHTML($wrapped, LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        foreach (iterator_to_array($doc->childNodes) as $child) {
            if ($child->nodeType === XML_PI_NODE) {
                $doc->removeChild($child);
            }
        }

        $root = $doc->getElementsByTagName('div')->item(0);
        if (! $root instanceof DOMElement) {
            return strip_tags($raw);
        }

        $this->sanitizeNodeChildren($doc, $root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeNodeChildren(DOMDocument $doc, DOMNode $parent): void
    {
        $children = iterator_to_array($parent->childNodes);

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);

                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE || ! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::FORBIDDEN_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeNodeChildren($doc, $child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];
        $attrs = iterator_to_array($element->attributes);

        foreach ($attrs as $attr) {
            $name = strtolower($attr->nodeName);

            if (str_starts_with($name, 'on') || ! in_array($name, $allowed, true)) {
                $element->removeAttribute($attr->nodeName);

                continue;
            }

            if ($name === 'href') {
                $url = $this->sanitizeUrl($attr->nodeValue, allowMailto: true);
                if ($url === null) {
                    $element->removeAttribute('href');
                } else {
                    $element->setAttribute('href', $url);
                }
            } elseif ($name === 'src') {
                $url = $this->sanitizeUrl($attr->nodeValue, allowMailto: false);
                if ($url === null) {
                    $element->removeAttribute('src');
                } else {
                    if (
                        preg_match('~^(?:https?://bakawan\.banjarmasinkota\.go\.id)?/(uploads/posts/[^?#]+)$~i', $url, $m) === 1
                        && ! str_contains($m[1], '..')
                    ) {
                        $relative = ltrim($m[1], '/');
                        if (Storage::disk('public')->exists($relative)) {
                            $url = '/storage/'.$relative;
                        } elseif (is_file(public_path($relative))) {
                            $url = '/'.$relative;
                        }
                    }
                    $element->setAttribute('src', $url);
                }
            }
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function sanitizeUrl(string $value, bool $allowMailto): ?string
    {
        $trimmed = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($trimmed === '') {
            return null;
        }

        // Remove whitespace/control characters that could obfuscate a scheme like "java\tscript:"
        $normalized = preg_replace('/[\x00-\x20]+/', '', $trimmed) ?? '';

        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '#')) {
            return str_starts_with($normalized, '//') ? null : $trimmed;
        }

        $scheme = strtolower((string) parse_url($normalized, PHP_URL_SCHEME));
        $allowedSchemes = $allowMailto ? ['http', 'https', 'mailto'] : ['http', 'https'];

        if (! in_array($scheme, $allowedSchemes, true)) {
            return null;
        }

        return $trimmed;
    }
}
