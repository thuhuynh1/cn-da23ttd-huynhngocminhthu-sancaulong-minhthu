<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class StaticPageContentSanitizer
{
    private const ALLOWED_ELEMENTS = [
        'a', 'blockquote', 'br', 'div', 'em', 'h2', 'h3', 'hr',
        'i', 'li', 'ol', 'p', 'span', 'strong', 'u', 'ul',
    ];

    private const VOID_ELEMENTS = ['br', 'hr'];

    private const DROP_ELEMENTS = [
        'applet', 'base', 'embed', 'form', 'iframe', 'link', 'meta',
        'object', 'script', 'style', 'svg', 'template',
    ];

    public function sanitize(string $content): string
    {
        if ($content === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadHTML(
                '<?xml encoding="UTF-8"><html><body><div id="static-page-content">'
                    . $content
                    . '</div></body></html>',
                LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (! $loaded) {
            throw new \RuntimeException('Không thể xử lý nội dung HTML của trang.');
        }

        $root = (new DOMXPath($document))->query('//*[@id="static-page-content"]')->item(0);
        if (! $root) {
            throw new \RuntimeException('Không thể tìm vùng nội dung trang.');
        }

        return $this->sanitizeChildren($root);
    }

    private function sanitizeChildren(DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $this->sanitizeNode($child);
        }

        return $html;
    }

    private function sanitizeNode(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return esc((string) $node->nodeValue, 'html');
        }

        if (! $node instanceof DOMElement) {
            return $this->sanitizeChildren($node);
        }

        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP_ELEMENTS, true)) {
            return '';
        }

        $children = $this->sanitizeChildren($node);
        if (! in_array($tag, self::ALLOWED_ELEMENTS, true)) {
            return $children;
        }

        $attributes = $this->safeAttributes($node, $tag);
        $openingTag = '<' . $tag . $attributes . '>';

        return in_array($tag, self::VOID_ELEMENTS, true)
            ? $openingTag
            : $openingTag . $children . '</' . $tag . '>';
    }

    private function safeAttributes(DOMElement $element, string $tag): string
    {
        $attributes = '';
        if ($tag === 'a') {
            $href = $element->getAttribute('href');
            $safeHref = $this->safeHref($href);
            if ($safeHref !== null) {
                $attributes .= ' href="' . esc($safeHref, 'attr') . '"';
            }

            if ($element->hasAttribute('title')) {
                $attributes .= ' title="' . esc($element->getAttribute('title'), 'attr') . '"';
            }

            if ($element->getAttribute('target') === '_blank') {
                $attributes .= ' target="_blank" rel="noopener noreferrer"';
            }
        }

        if (in_array($tag, ['div', 'h2', 'h3', 'p', 'span'], true)) {
            $alignment = $this->safeTextAlignment($element->getAttribute('style'));
            if ($alignment !== null) {
                $attributes .= ' style="text-align: ' . $alignment . ';"';
            }
        }

        return $attributes;
    }

    private function safeHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '//') || str_contains($href, '\\')
            || preg_match('/[\x00-\x20]/', $href) === 1) {
            return null;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);
        if ($scheme === null) {
            return $href;
        }

        if (! in_array(strtolower($scheme), ['http', 'https', 'mailto'], true)) {
            return null;
        }

        return $href;
    }

    private function safeTextAlignment(string $style): ?string
    {
        if (preg_match('/(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)/i', $style, $matches) !== 1) {
            return null;
        }

        return strtolower($matches[1]);
    }
}
