<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Formatted text for the long yearbook messages: the four messages and the
 * cover story. Words can be highlighted in the editor and given their own
 * font, size, colour, bold / italic / underline; paragraphs can be aligned.
 *
 * Until something is formatted the text is stored as plain text, as before.
 * Formatted text is stored as a small, fixed set of HTML inside
 * <div data-yb-rich>…</div>:
 *
 *   <div data-align="center">   a paragraph (align: left, center, right, justify)
 *   <b> <i> <u> <br>
 *   <span data-font="lora" data-color="#9b1c1c" data-size="120">
 *                               a yearbook font key, a #rrggbb colour, a size in %
 *
 * Everything else is removed when it is saved (sanitize), so what is stored can
 * be printed as it is.
 */
final class YearbookRichText
{
    /** The message fields that can be formatted (the faculty list is laid out by line, so it stays plain). */
    public const KEYS = ['secretary_message', 'principal_message', 'mayor_message', 'adviser_message', 'cover_story'];

    public const SIZES = [70, 200];

    private const ALIGN = ['left', 'center', 'right', 'justify'];

    public static function isRich(?string $text): bool
    {
        return is_string($text) && str_starts_with(ltrim($text), '<div data-yb-rich');
    }

    /** A submitted value, cleaned: plain text stays as it is, formatted text keeps only the markup above. */
    public static function sanitize(string $value): string
    {
        if (!self::isRich($value)) {
            return $value;
        }

        $blocks = '';
        foreach (self::topNodes($value) as $node) {
            $blocks .= self::clean($node);
        }

        return '<div data-yb-rich>' . $blocks . '</div>';
    }

    /** The words alone, one paragraph per line: for checks, counts, the AI and copying. */
    public static function plain(?string $text): string
    {
        $text = (string) $text;
        if (!self::isRich($text)) {
            return $text;
        }

        $out = '';
        $walk = function (DOMNode $node) use (&$walk, &$out) {
            foreach ($node->childNodes as $child) {
                if ($child instanceof DOMText) {
                    $out .= $child->nodeValue;
                } elseif ($child instanceof DOMElement) {
                    $name = strtolower($child->nodeName);
                    if ($name === 'br') {
                        $out .= "\n";
                    } elseif ($name === 'div' || $name === 'p') {
                        if ($out !== '' && !str_ends_with($out, "\n")) {
                            $out .= "\n";
                        }
                        $walk($child);
                        if (!str_ends_with($out, "\n")) {
                            $out .= "\n";
                        }
                    } else {
                        $walk($child);
                    }
                }
            }
        };
        $root = self::root($text);
        if ($root) {
            $walk($root);
        }

        return trim($out);
    }

    /**
     * The paragraphs to print, each as safe HTML with its alignment. Plain text
     * gives one paragraph per non-empty line, as before.
     *
     * @return list<array{html: string, align: ?string}>
     */
    public static function paragraphs(?string $text): array
    {
        $text = (string) $text;
        if (!self::isRich($text)) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text))));
            return array_map(fn($line) => ['html' => e($line), 'align' => null], $lines);
        }

        $fonts = YearbookText::allFonts();
        $paragraphs = [];
        $inline = [];
        $flush = function (?string $align, array $nodes) use (&$paragraphs, $fonts) {
            $html = implode('', array_map(fn($n) => self::render($n, $fonts), $nodes));
            $html = preg_replace('#^(?:<br/>)+|(?:<br/>)+$#', '', $html);
            if (trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) !== '') {
                $paragraphs[] = ['html' => $html, 'align' => $align];
            }
        };

        foreach (self::topNodes($text) as $node) {
            if ($node instanceof DOMElement && in_array(strtolower($node->nodeName), ['div', 'p'], true)) {
                if ($inline) {
                    $flush(null, $inline);
                    $inline = [];
                }
                $align = $node->getAttribute('data-align');
                $flush(in_array($align, self::ALIGN, true) ? $align : null, iterator_to_array($node->childNodes));
            } else {
                $inline[] = $node;
            }
        }
        if ($inline) {
            $flush(null, $inline);
        }

        return $paragraphs;
    }

    /** The paragraphs as one HTML string, for a single block (e.g. the cover story). */
    public static function html(?string $text): string
    {
        return implode('', array_map(
            fn($p) => '<p' . ($p['align'] ? " style=\"text-align: {$p['align']}\"" : '') . '>' . $p['html'] . '</p>',
            self::paragraphs($text)
        ));
    }

    /**
     * The font keys used for highlighted words, so the PDF can register them.
     *
     * @param  iterable<string|null>  $texts
     * @return list<string>
     */
    public static function fontKeys(iterable $texts): array
    {
        $keys = [];
        foreach ($texts as $text) {
            if (self::isRich($text) && preg_match_all('/data-font="([a-z0-9-]+)"/', (string) $text, $m)) {
                array_push($keys, ...$m[1]);
            }
        }
        return array_values(array_unique($keys));
    }

    // ── Parsing and cleaning ─────────────────────────────────────────────────

    private static function root(string $html): ?DOMElement
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return null;
        }
        foreach ($body->childNodes as $child) {
            if ($child instanceof DOMElement && $child->hasAttribute('data-yb-rich')) {
                return $child;
            }
        }
        return $body;
    }

    /** @return list<DOMNode> */
    private static function topNodes(string $html): array
    {
        $root = self::root($html);
        return $root ? iterator_to_array($root->childNodes) : [];
    }

    /** One node as allowed markup; anything not allowed keeps only its words. */
    private static function clean(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }

        $name = strtolower($node->nodeName);
        if (in_array($name, ['script', 'style', 'template', 'iframe', 'object', 'svg', 'math'], true)) {
            return '';
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= self::clean($child);
        }

        switch ($name) {
            case 'br':
                return '<br>';
            case 'b':
            case 'strong':
                return "<b>{$inner}</b>";
            case 'i':
            case 'em':
                return "<i>{$inner}</i>";
            case 'u':
                return "<u>{$inner}</u>";
            case 'div':
            case 'p':
                $align = $node->getAttribute('data-align');
                return in_array($align, self::ALIGN, true)
                    ? "<div data-align=\"{$align}\">{$inner}</div>"
                    : "<div>{$inner}</div>";
            case 'span':
                $attrs = self::spanAttributes($node);
                return $attrs ? "<span{$attrs}>{$inner}</span>" : $inner;
            default:
                return $inner;
        }
    }

    private static function spanAttributes(DOMElement $span): string
    {
        $attrs = '';
        $font = $span->getAttribute('data-font');
        if ($font !== '' && isset(YearbookText::allFonts()[$font])) {
            $attrs .= " data-font=\"{$font}\"";
        }
        $color = strtolower($span->getAttribute('data-color'));
        if (preg_match('/^#[0-9a-f]{6}$/', $color)) {
            $attrs .= " data-color=\"{$color}\"";
        }
        $size = $span->getAttribute('data-size');
        if (ctype_digit($size) && (int) $size >= self::SIZES[0] && (int) $size <= self::SIZES[1]) {
            $attrs .= ' data-size="' . (int) $size . '"';
        }
        return $attrs;
    }

    /** Stored markup (already clean) as HTML for the PDF renderer. */
    private static function render(DOMNode $node, array $fonts): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }

        $inner = '';
        foreach ($node->childNodes as $child) {
            $inner .= self::render($child, $fonts);
        }

        switch (strtolower($node->nodeName)) {
            case 'br':
                return '<br/>';
            case 'b':
            case 'strong':
                return "<b>{$inner}</b>";
            case 'i':
            case 'em':
                return "<i>{$inner}</i>";
            case 'u':
                return "<u>{$inner}</u>";
            case 'div':
            case 'p':
                return $inner . '<br/>';   // a paragraph inside a paragraph: a line break
            case 'span':
                $style = [];
                $font = $node->getAttribute('data-font');
                if (isset($fonts[$font])) {
                    $style[] = 'font-family: ' . $fonts[$font]['stack'];
                }
                $color = strtolower($node->getAttribute('data-color'));
                if (preg_match('/^#[0-9a-f]{6}$/', $color)) {
                    $style[] = "color: {$color}";
                }
                $size = $node->getAttribute('data-size');
                if (ctype_digit($size) && (int) $size >= self::SIZES[0] && (int) $size <= self::SIZES[1]) {
                    $style[] = 'font-size: ' . (int) $size . '%';
                }
                return $style
                    ? '<span style="' . htmlspecialchars(implode('; ', $style), ENT_QUOTES, 'UTF-8') . '">' . $inner . '</span>'
                    : $inner;
            default:
                return $inner;
        }
    }
}
