<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class ContentSanitizerService
{
    private const REMOVED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta', 'title',
        'svg', 'math', 'video', 'audio', 'source', 'button', 'select', 'textarea', 'input',
    ];

    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'span', 'div',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'hr',
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<body>'.mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8').'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        if (! $body) {
            return '';
        }

        $this->cleanNode($body);

        $output = '';

        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    protected function cleanNode(DOMNode $node): void
    {
        // Collect first because removing nodes while iterating can skip siblings.
        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::REMOVED_TAGS, true)) {
                    $child->parentNode?->removeChild($child);

                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $this->unwrap($child);

                    continue;
                }

                $this->cleanAttributes($child, $tag);
            }

            if ($child->parentNode) {
                $this->cleanNode($child);
            }
        }
    }

    protected function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent) {
            return;
        }

        while ($element->firstChild) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    protected function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = match ($tag) {
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title', 'loading'],
            default => [],
        };

        $remove = [];

        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->nodeName);

            if (! in_array($name, $allowed, true)) {
                $remove[] = $attribute->nodeName;

                continue;
            }

            if (in_array($name, ['href', 'src'], true)) {
                $value = trim($attribute->nodeValue);

                if (preg_match('/^(javascript|data|vbscript):/i', $value)) {
                    $remove[] = $attribute->nodeName;
                }
            }
        }

        foreach ($remove as $name) {
            $element->removeAttribute($name);
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        if ($tag === 'img') {
            $element->setAttribute('loading', 'lazy');
        }
    }
}
