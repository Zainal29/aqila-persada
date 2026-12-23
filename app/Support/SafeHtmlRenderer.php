<?php

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMProcessingInstruction;
use DOMText;

class SafeHtmlRenderer
{
    /**
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'code', 'pre', 'a', 'hr',
    ];

    /**
     * @var list<string>
     */
    private const BLOCKED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'button',
        'textarea', 'select', 'meta', 'link', 'base',
    ];

    public static function render(?string $content): string
    {
        if ($content === null || trim($content) === '') {
            return '';
        }

        if (strip_tags($content) === $content) {
            return nl2br(e($content), false);
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->loadHTML(
                '<?xml encoding="utf-8" ?><div data-safe-root="1">'.$content.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
            );

            $root = self::findRootElement($dom);

            if (! $root instanceof DOMElement) {
                return nl2br(e(strip_tags($content)), false);
            }

            $children = [];
            foreach ($root->childNodes as $child) {
                $children[] = $child;
            }

            foreach ($children as $child) {
                self::sanitizeNode($child);
            }

            $output = '';
            foreach ($root->childNodes as $child) {
                $saved = $dom->saveHTML($child);
                if (is_string($saved)) {
                    $output .= $saved;
                }
            }

            return trim($output);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private static function findRootElement(DOMDocument $dom): ?DOMElement
    {
        foreach ($dom->childNodes as $child) {
            if ($child instanceof DOMElement && $child->getAttribute('data-safe-root') === '1') {
                return $child;
            }
        }

        return null;
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        if ($node instanceof DOMText) {
            return;
        }

        if ($node instanceof DOMComment || $node instanceof DOMProcessingInstruction) {
            $node->parentNode?->removeChild($node);

            return;
        }

        if (! $node instanceof DOMElement) {
            $node->parentNode?->removeChild($node);

            return;
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, self::BLOCKED_TAGS, true)) {
            $node->parentNode?->removeChild($node);

            return;
        }

        $initialChildren = [];
        foreach ($node->childNodes as $child) {
            $initialChildren[] = $child;
        }

        foreach ($initialChildren as $child) {
            self::sanitizeNode($child);
        }

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            $parent = $node->parentNode;

            if ($parent instanceof DOMNode) {
                $survivingChildren = [];
                foreach ($node->childNodes as $child) {
                    $survivingChildren[] = $child;
                }

                foreach ($survivingChildren as $child) {
                    $parent->insertBefore($child, $node);
                }

                $parent->removeChild($node);
            }

            return;
        }

        self::sanitizeAttributes($node, $tag);
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $safeHref = null;
        $attributeNames = [];

        foreach ($element->attributes as $attribute) {
            $attributeNames[] = $attribute->name;
        }

        foreach ($attributeNames as $name) {
            if ($tag === 'a' && strtolower($name) === 'href') {
                $candidate = trim($element->getAttribute($name));
                if (self::isSafeUrl($candidate)) {
                    $safeHref = $candidate;
                }
            }

            $element->removeAttribute($name);
        }

        if ($tag === 'a' && $safeHref !== null) {
            $element->setAttribute('href', $safeHref);
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        $normalized = preg_replace('/[\x00-\x20\x7f]+/', '', $url);

        if (! is_string($normalized) || $normalized === '') {
            return false;
        }

        $lower = strtolower($normalized);

        if (str_starts_with($lower, '//')) {
            return false;
        }

        return str_starts_with($lower, 'http://')
            || str_starts_with($lower, 'https://')
            || str_starts_with($lower, 'mailto:')
            || str_starts_with($lower, '/')
            || str_starts_with($lower, '#');
    }
}
