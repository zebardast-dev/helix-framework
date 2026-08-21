<?php

namespace Helix\Media\Handlers;

use DOMDocument;
use DOMElement;
use DOMProcessingInstruction;
use Helix\Media\FileHandler;

class SvgHandler extends FileHandler
{
    protected array $blockedTags = [
        'script', 'iframe', 'object', 'embed',
        'link', 'meta', 'foreignobject', 'handler',
    ];

    protected array $animationTags = [
        'animate', 'set', 'animatetransform', 'animatemotion',
    ];

    protected array $urlAttributes = [
        'href', 'xlink:href', 'src', 'action', 'formaction',
        'data', 'from', 'to', 'values', 'by',
    ];

    protected array $styleBlacklist = [
        'javascript:', 'expression(', '@import', 'behavior:', '-moz-binding',
    ];

    public function mimes(): array
    {
        return ['svg' => 'image/svg+xml'];
    }

    public function sanitize(array $file): array
    {
        if (!$this->hasExtension($file['name'] ?? '', 'svg')) {
            return $file;
        }

        if (!empty($file['error']) || empty($file['tmp_name']) || !is_readable($file['tmp_name'])) {
            return $file;
        }

        $content   = file_get_contents($file['tmp_name']);
        $sanitized = $content === false ? false : $this->sanitizeSvg($content);

        if ($sanitized === false || file_put_contents($file['tmp_name'], $sanitized) === false) {
            $file['error'] = __('Invalid or unsafe SVG file.');
        }

        return $file;
    }

    public function adminHead(): void
    {
        echo '<style>
            td.media-icon img[src$=".svg"],
            img.attachment-thumbnail[src$=".svg"],
            .thumbnail img[src$=".svg"] {
                width: 100% !important;
                height: auto !important;
            }
        </style>';
    }

    protected function sanitizeSvg(string $content): string|false
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $dom    = new DOMDocument();
        $loaded = $dom->loadXML($content, LIBXML_NONET | LIBXML_NOCDATA);

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || $dom->doctype !== null) {
            return false;
        }

        $root = $dom->documentElement;

        if (!$root instanceof DOMElement || strtolower($root->localName) !== 'svg') {
            return false;
        }

        $this->cleanElement($root);

        return $dom->saveXML($root);
    }

    protected function cleanElement(DOMElement $el): void
    {
        $this->cleanAttributes($el);

        if (strtolower($el->localName) === 'style') {
            if (!$this->isSafeStyle($el->textContent)) {
                $el->textContent = '';
            }
            return;
        }

        $toRemove = [];

        foreach ($el->childNodes as $child) {
            if ($child instanceof DOMProcessingInstruction) {
                $toRemove[] = $child;
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            if (in_array(strtolower($child->localName), $this->blockedTags, true)
                || $this->isUnsafeAnimation($child)) {
                $toRemove[] = $child;
                continue;
            }

            $this->cleanElement($child);
        }

        foreach ($toRemove as $node) {
            $el->removeChild($node);
        }
    }

    protected function cleanAttributes(DOMElement $el): void
    {
        $toRemove = [];

        foreach ($el->attributes as $attr) {
            $name = strtolower($attr->name);

            if (str_starts_with($name, 'on')) {
                $toRemove[] = $attr->name;
                continue;
            }

            if ($name === 'style') {
                if (!$this->isSafeStyle($attr->value)) {
                    $toRemove[] = $attr->name;
                }
                continue;
            }

            if (in_array($name, $this->urlAttributes, true) && !$this->isSafeUrl($attr->value)) {
                $toRemove[] = $attr->name;
            }
        }

        foreach ($toRemove as $name) {
            $el->removeAttribute($name);
        }
    }

    /**
     * SMIL can rewrite an attribute after load, so animations that target an
     * event handler or a URL attribute are dropped entirely.
     */
    protected function isUnsafeAnimation(DOMElement $el): bool
    {
        if (!in_array(strtolower($el->localName), $this->animationTags, true)) {
            return false;
        }

        $target = strtolower($el->getAttribute('attributeName'));

        return str_starts_with($target, 'on') || in_array($target, $this->urlAttributes, true);
    }

    protected function isSafeUrl(string $value): bool
    {
        $value = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $value));

        if ($value === '' || str_starts_with($value, '#')) {
            return true;
        }

        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#', $value)) {
            return true;
        }

        if (!preg_match('/^[a-z][a-z0-9+.\-]*:/', $value)) {
            return true;
        }

        return (bool) preg_match('/^(https?|mailto|tel):/', $value);
    }

    protected function isSafeStyle(string $value): bool
    {
        $value = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $value));

        foreach ($this->styleBlacklist as $needle) {
            if (str_contains($value, $needle)) {
                return false;
            }
        }

        return true;
    }
}
