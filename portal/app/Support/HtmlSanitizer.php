<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list sanitizer for content written in the rich text editor.
 *
 * Keeps formatting (headings, bold, colour, font, size, lists, alignment, links,
 * images, tables) and drops everything else: scripts, event handlers, iframes,
 * forms, javascript: links and any CSS outside a short list of safe properties.
 */
class HtmlSanitizer
{
    private const TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup', 'span', 'div', 'mark', 'small',
        'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a', 'hr', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'caption', 'pre', 'code',
    ];

    /** Tags removed together with their content. */
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link'];

    private const ATTRS = [
        '*' => ['style', 'class'],
        'a' => ['href', 'title', 'target'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'], 'th' => ['colspan', 'rowspan', 'scope'],
        'ol' => ['start', 'type'],
    ];

    private const CSS = ['color', 'background-color', 'font-family', 'font-size', 'font-weight', 'font-style', 'text-decoration', 'text-decoration-line', 'text-align', 'line-height', 'margin-left', 'padding-left', 'width', 'list-style-type'];

    /** Editor classes we keep; anything else is dropped so pasted Word/Docs markup does not restyle the site. */
    private const CLASSES = ['text-left', 'text-center', 'text-right', 'text-justify', 'callout', 'lead'];

    private const FONT_SIZES = [1 => 'x-small', 2 => 'small', 3 => 'medium', 4 => 'large', 5 => 'x-large', 6 => 'xx-large', 7 => 'xx-large'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root, $doc);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node, DOMDocument $doc): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP, true)) {
                $node->removeChild($child);

                continue;
            }
            // Map legacy/editor tags to allowed ones.
            if ($tag === 'h1') {
                $child = self::rename($child, 'h2', $doc);
                $tag = 'h2';
            } elseif (in_array($tag, ['h5', 'h6'], true)) {
                $child = self::rename($child, 'h4', $doc);
                $tag = 'h4';
            } elseif ($tag === 'font') {
                $style = [];
                if ($c = $child->getAttribute('color')) {
                    $style[] = 'color: '.$c;
                }
                if ($f = $child->getAttribute('face')) {
                    $style[] = 'font-family: '.$f;
                }
                if (($s = (int) $child->getAttribute('size')) && isset(self::FONT_SIZES[$s])) {
                    $style[] = 'font-size: '.self::FONT_SIZES[$s];
                }
                $child = self::rename($child, 'span', $doc);
                $child->setAttribute('style', implode('; ', $style));
                $tag = 'span';
            }

            self::walk($child, $doc);

            if (! in_array($tag, self::TAGS, true)) {
                // Unknown wrapper: keep its (already cleaned) children, drop the tag.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }
            self::cleanAttributes($child, $tag);
        }
    }

    private static function rename(DOMElement $el, string $tag, DOMDocument $doc): DOMElement
    {
        $new = $doc->createElement($tag);
        foreach (iterator_to_array($el->attributes) as $a) {
            $new->setAttribute($a->name, $a->value);
        }
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);

        return $new;
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::ATTRS['*'], self::ATTRS[$tag] ?? []);
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);
            $value = trim($attr->value);
            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);

                continue;
            }
            $clean = match ($name) {
                'style' => self::style($value),
                'class' => implode(' ', array_intersect(preg_split('/\s+/', $value), self::CLASSES)),
                'href' => self::url($value, true),
                'src' => self::url($value, false),
                'target' => $value === '_blank' ? '_blank' : '',
                'width', 'height', 'colspan', 'rowspan', 'start' => preg_match('/^\d{1,4}$/', $value) ? $value : '',
                'type' => in_array($value, ['1', 'a', 'A', 'i', 'I'], true) ? $value : '',
                'scope' => in_array($value, ['row', 'col'], true) ? $value : '',
                'loading' => 'lazy',
                default => mb_substr($value, 0, 300),
            };
            if ($clean === '' || $clean === null) {
                $el->removeAttribute($attr->name);
            } else {
                $el->setAttribute($attr->name, $clean);
            }
        }
        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
        if ($tag === 'img') {
            if (! $el->hasAttribute('src')) {
                $el->parentNode?->removeChild($el);

                return;
            }
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
        }
    }

    private static function style(string $style): string
    {
        $keep = [];
        foreach (explode(';', $style) as $decl) {
            if (! str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = array_map('trim', explode(':', $decl, 2));
            $prop = strtolower($prop);
            if (! in_array($prop, self::CSS, true) || $val === '' || strlen($val) > 120) {
                continue;
            }
            // No url(), expressions, escapes, imports or comments; only plain values.
            if (preg_match('/url\s*\(|expression|javascript|@import|\\\\|\/\*|[<>{}]/i', $val)) {
                continue;
            }
            if (! preg_match('/^[\w\s#%.,\'"()+-]+$/u', $val)) {
                continue;
            }
            $keep[] = $prop.': '.$val;
        }

        return implode('; ', $keep);
    }

    public static function url(string $url, bool $link): string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5));
        $plain = preg_replace('/[\x00-\x20]+/', '', $url);
        if ($plain === '') {
            return '';
        }
        if (str_starts_with($plain, '/') && ! str_starts_with($plain, '//')) {
            return $url;
        }
        if (str_starts_with($plain, '#') && $link) {
            return $url;
        }
        $scheme = strtolower((string) parse_url($plain, PHP_URL_SCHEME));
        $ok = $link ? ['http', 'https', 'mailto', 'tel'] : ['https', 'http'];
        if (in_array($scheme, $ok, true)) {
            return $url;
        }
        if ($scheme === '' && $link && ! str_contains($plain, ':')) {
            return $url; // relative link
        }

        return '';
    }
}
