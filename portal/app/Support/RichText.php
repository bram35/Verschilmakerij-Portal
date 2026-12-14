<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Makes rich text from the editor safe to show.
 *
 * Instead of trying to remove dangerous things, this rebuilds the HTML from
 * scratch and only keeps a short allowlist of tags. All text is escaped again
 * and the only attribute that survives is a checked href on links.
 */
class RichText
{
    /**
     * Tags that are kept. Anything else is removed, but its text is kept.
     *
     * @var list<string>
     */
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a'];

    /**
     * Tags that are removed together with everything inside them.
     *
     * @var list<string>
     */
    private const DROPPED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math', 'head', 'title', 'textarea', 'select'];

    private const VOID_TAGS = ['br'];

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="rich-text-root">'.$html.'</div></body></html>',
            LIBXML_NONET,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('rich-text-root');

        if ($root === null) {
            return null;
        }

        $clean = trim(self::children($root));

        // Empty paragraphs at the start or end (from pressing Enter) are not useful.
        $clean = preg_replace('/^(<p>(<br>)?<\/p>)+|(<p>(<br>)?<\/p>)+$/', '', $clean) ?? $clean;

        // An editor that is "empty" still sends <p></p>.
        if (trim(strip_tags($clean)) === '') {
            return null;
        }

        return $clean;
    }

    /**
     * Turn plain text (old messages, ziekmelding notes) into safe HTML.
     */
    public static function fromPlainText(?string $text): ?string
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [];

        return collect($paragraphs)
            ->map(fn (string $paragraph) => '<p>'.preg_replace('/\R/', '<br>', e(trim($paragraph))).'</p>')
            ->implode('');
    }

    /**
     * Plain text version, for previews in the list.
     */
    public static function toPlainText(?string $html): string
    {
        $text = preg_replace('/<\/(p|h2|h3|li|blockquote)>|<br\s*\/?>/i', ' ', $html ?? '') ?? '';

        return str(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'))->squish()->toString();
    }

    private static function children(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            $output .= self::node($child);
        }

        return $output;
    }

    private static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return htmlspecialchars($node->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! $node instanceof DOMElement) {
            return ''; // comments, processing instructions, ...
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, self::DROPPED_TAGS, true)) {
            return '';
        }

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            return self::children($node);
        }

        $tag = match ($tag) {
            'b' => 'strong',
            'i' => 'em',
            default => $tag,
        };

        if (in_array($tag, self::VOID_TAGS, true)) {
            return "<{$tag}>";
        }

        $attributes = '';

        if ($tag === 'a') {
            $href = self::safeUrl($node->getAttribute('href'));

            if ($href === null) {
                return self::children($node);
            }

            $attributes = ' href="'.htmlspecialchars($href, ENT_QUOTES | ENT_HTML5, 'UTF-8').'" target="_blank" rel="noopener noreferrer nofollow"';
        }

        return "<{$tag}{$attributes}>".self::children($node)."</{$tag}>";
    }

    private static function safeUrl(string $url): ?string
    {
        $url = trim($url);

        if (preg_match('/^(https?:\/\/|mailto:)/i', $url) !== 1) {
            return null;
        }

        return $url;
    }
}
