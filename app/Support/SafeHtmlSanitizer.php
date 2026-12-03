<?php

declare(strict_types=1);

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict allowlist-based HTML sanitizer to prevent Stored XSS and DomPDF HTML/SSRF injection
 * across CMS pages/posts and official school letter templates.
 */
final class SafeHtmlSanitizer
{
    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_TAGS = [
        'p' => ['class', 'align'],
        'br' => [],
        'hr' => ['class'],
        'div' => ['class', 'align'],
        'span' => ['class'],
        'h1' => ['class'],
        'h2' => ['class'],
        'h3' => ['class'],
        'h4' => ['class'],
        'h5' => ['class'],
        'h6' => ['class'],
        'strong' => ['class'],
        'b' => ['class'],
        'em' => ['class'],
        'i' => ['class'],
        'u' => ['class'],
        's' => ['class'],
        'sub' => [],
        'sup' => [],
        'small' => ['class'],
        'blockquote' => ['class'],
        'pre' => ['class'],
        'code' => ['class'],
        'ul' => ['class'],
        'ol' => ['class', 'start', 'type'],
        'li' => ['class'],
        'table' => ['class', 'border', 'cellpadding', 'cellspacing', 'width'],
        'thead' => ['class'],
        'tbody' => ['class'],
        'tfoot' => ['class'],
        'tr' => ['class'],
        'th' => ['class', 'colspan', 'rowspan', 'align', 'width'],
        'td' => ['class', 'colspan', 'rowspan', 'align', 'width'],
        'a' => ['href', 'title', 'class', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'class', 'width', 'height'],
        'figure' => ['class'],
        'figcaption' => ['class'],
    ];

    /**
     * Tags whose entire subtree (including text content) must be removed.
     *
     * @var list<string>
     */
    private const DROP_WITH_CONTENT = [
        'script',
        'style',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'template',
        'noscript',
        'head',
        'title',
        'meta',
        'link',
        'base',
        'form',
    ];

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__sista_sanitize_root">'.$html.'</div></body></html>';
        $loaded = $dom->loadHTML(
            '<?xml encoding="utf-8" ?>'.$wrapped,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        if (! $loaded) {
            return e($html);
        }

        $root = $dom->getElementById('__sista_sanitize_root');
        if (! $root instanceof DOMElement) {
            return e($html);
        }

        self::sanitizeNodeChildren($root, $dom);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child) ?: '';
        }

        return $output;
    }

    private static function sanitizeNodeChildren(DOMNode $parent, DOMDocument $dom): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);

                continue;
            }

            if ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);

                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $parent->removeChild($node);

                    continue;
                }

                if (! array_key_exists($tag, self::ALLOWED_TAGS)) {
                    // Unwrap disallowed container tags while keeping sanitized inner text/children
                    self::sanitizeNodeChildren($node, $dom);
                    while ($node->firstChild !== null) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);

                    continue;
                }

                self::sanitizeAttributes($node, $tag);
                self::sanitizeNodeChildren($node, $dom);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowedAttrs = self::ALLOWED_TAGS[$tag] ?? [];
        $attributeNames = [];
        foreach ($element->attributes as $attr) {
            $attributeNames[] = $attr->name;
        }

        foreach ($attributeNames as $attrName) {
            $lowerName = strtolower($attrName);

            if (str_starts_with($lowerName, 'on') || ! in_array($lowerName, $allowedAttrs, true)) {
                $element->removeAttribute($attrName);

                continue;
            }

            $value = trim($element->getAttribute($attrName));

            if (in_array($lowerName, ['href', 'src'], true)) {
                if (! self::isSafeUrl($value, $lowerName === 'src')) {
                    $element->removeAttribute($attrName);

                    continue;
                }
            }
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url, bool $isImageSrc): bool
    {
        if ($url === '') {
            return false;
        }

        // Strip ASCII control characters and whitespace tricks (e.g., "java\tscript:")
        $normalized = preg_replace('/[\x00-\x20]+/', '', $url) ?? '';
        $lower = strtolower($normalized);

        if (
            str_starts_with($lower, '#')
            || (str_starts_with($lower, '/') && ! str_starts_with($lower, '//'))
        ) {
            return true;
        }

        if ($isImageSrc && preg_match('#^data:image/(?:png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#i', $normalized) === 1) {
            return true;
        }

        $scheme = parse_url($normalized, PHP_URL_SCHEME);
        if (! is_string($scheme)) {
            return false;
        }

        $allowedSchemes = $isImageSrc ? ['https', 'http'] : ['https', 'http', 'mailto', 'tel'];

        return in_array(strtolower($scheme), $allowedSchemes, true);
    }
}
