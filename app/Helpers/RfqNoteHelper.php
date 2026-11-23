<?php

namespace App\Helpers;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * RfqNoteHelper
 *
 * Centralized sanitization, legacy backward compatibility, and multi-channel
 * transformation engine for RFQ notes and item descriptions.
 */
class RfqNoteHelper
{
    /**
     * Singleton HTMLPurifier instance.
     */
    private static ?HTMLPurifier $purifier = null;

    /**
     * Get or initialize the configured HTMLPurifier instance.
     */
    public static function getPurifier(): HTMLPurifier
    {
        if (self::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();

            // Disable definition cache directory to ensure compatibility
            // across all CLI, containerized, and read-only environments.
            $config->set('Cache.DefinitionImpl', null);

            // Whitelist permitted formatting and structural elements, including span[style] and font[color].
            $config->set('HTML.Allowed', 'b,strong,i,em,u,s,ul,ol,li,p,br,span[style],font[color]');
            $config->set('CSS.AllowedProperties', ['color', 'font-weight', 'font-style', 'text-decoration']);

            // Ensure UTF-8 character encoding and consistent HTML doctype.
            $config->set('Core.Encoding', 'UTF-8');
            $config->set('HTML.Doctype', 'HTML 4.01 Transitional');

            self::$purifier = new HTMLPurifier($config);
            self::$purifier->purify('<b></b>');
        }

        return self::$purifier;
    }

    /**
     * Check if an HTML string consists solely of clean whitelisted tags with no attributes.
     */
    private static function isStrictlyCleanHtml(string $html): bool
    {
        if (preg_match('/<[a-zA-Z0-9]+[^>]*[\s=]/', $html)) {
            return false;
        }

        if (preg_match('/<\/?(?!b\b|strong\b|i\b|em\b|u\b|s\b|ul\b|ol\b|li\b|p\b|br\b)[a-zA-Z0-9]+/i', $html)) {
            return false;
        }

        if (substr_count($html, '<') !== substr_count($html, '>')) {
            return false;
        }

        if (preg_match_all('/<(\/)?([a-zA-Z0-9]+)\s*\/?>/', $html, $matches, PREG_SET_ORDER)) {
            $stack = [];
            foreach ($matches as $m) {
                $tag = strtolower($m[2]);
                if ($tag === 'br') {
                    continue;
                }
                if ($m[1] === '/') {
                    if (empty($stack) || array_pop($stack) !== $tag) {
                        return false;
                    }
                } else {
                    $stack[] = $tag;
                }
            }
            if (!empty($stack)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Sanitize rich HTML input.
     *
     * - Whitelists: <b>, <strong>, <i>, <em>, <u>, <s>, <ul>, <ol>, <li>, <p>, <br>
     * - Strips all attributes (id, class, style, onclick, etc.)
     * - Strips scripts, iframes, styles, and dangerous tags
     * - Balances unclosed tags and fixes malformed nesting
     * - Returns null for null, empty string for whitespace/empty
     *
     * @param string|null $html
     * @return string|null
     */
    public static function sanitize(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $html = self::normalizeSpaces($html);
        $trimmed = trim($html);
        if ($trimmed === '') {
            return '';
        }

        if (!str_contains($trimmed, '<')) {
            return $trimmed;
        }

        // Normalize <div> and <p> block tags into <br> line breaks
        $trimmed = self::normalizeBlockElements($trimmed);

        // Normalize raw newlines to <br> so multiline text is never collapsed into a single line
        $trimmed = self::normalizeNewlinesToBreaks($trimmed);

        // Collapse 3+ consecutive <br> tags to max 2 <br> (<br><br> = 1 blank line)
        $trimmed = preg_replace('/(?:<br\s*\/?>[\s\x{00a0}]*){3,}/ui', '<br><br>', $trimmed);

        // Fast path: if payload contains exclusively clean, whitelisted tags with no attributes
        if (self::isStrictlyCleanHtml($trimmed)) {
            return $trimmed;
        }

        // Normalize <del> and <strike> tags to standard <s>
        $normalized = (stripos($trimmed, 'strike') !== false || stripos($trimmed, 'del') !== false)
            ? preg_replace('/<(\/?)(strike|del)\b[^>]*>/i', '<$1s>', $trimmed)
            : $trimmed;

        // Normalize inline CSS styles (e.g. font-weight: bold -> <b>) so combined formatting coexists cleanly
        $normalized = self::normalizeStylesWithDom($normalized);

        $purified = self::getPurifier()->purify($normalized);

        // Strip unstyled / empty-styled span tags while keeping styled spans intact
        // E.g. <span>Text</span> -> Text, or <span style="">Text</span> -> Text
        while (preg_match('/<span(?:\s+style="")?\s*>(.*?)<\/span>/is', $purified)) {
            $purified = preg_replace('/<span(?:\s+style="")?\s*>(.*?)<\/span>/is', '$1', $purified);
        }

        return trim(self::collapseLineBreaks($purified));
    }

    /**
     * Detect if a string is legacy plain-text (i.e. contains no HTML formatting tags).
     * Accurately ignores mathematical/relational comparisons (e.g. "RAM < 8GB & CPU > 2GHz").
     *
     * @param string|null $content
     * @return bool
     */
    public static function isLegacyPlainText(?string $content): bool
    {
        if ($content === null || trim($content) === '') {
            return true;
        }

        $tagPattern = '/<\/?(p|br|b|strong|i|em|u|s|strike|del|ul|ol|li|div|span|font|h[1-6]|table|thead|tbody|tr|td|th|blockquote|pre|code|hr|a|img|script|style)\b[^>]*>/i';

        return !preg_match($tagPattern, $content);
    }

    /**
     * Normalize non-breaking spaces and entity variations to standard clean spaces.
     * Prevents raw "&nbsp;" entities from leaking into quotations and PDFs.
     *
     * @param string $content
     * @return string
     */
    public static function normalizeSpaces(string $content): string
    {
        // 1. Replace non-breaking space (U+00A0) and zero-width spaces with regular space
        $clean = str_replace(["\xc2\xa0", "\u{00a0}", "\u{200b}"], ' ', $content);

        // 2. Replace literal &nbsp; &nbsp (without semicolon), &#160;, and &amp;nbsp; with regular space
        $clean = preg_replace('/&(?:amp;)?nbsp;?|&#160;?/i', ' ', $clean);

        return $clean;
    }

    /**
     * Check whether content contains meaningful visible text or elements.
     * Accurately flags empty markup such as "<p><br></p>", "<p></p>", "<p>&nbsp;</p>", etc.
     *
     * @param string|null $content
     * @return bool
     */
    public static function hasVisibleContent(?string $content): bool
    {
        if ($content === null || trim($content) === '') {
            return false;
        }

        // If it contains an image or embedded element, it has visible content
        if (preg_match('/<(?:img|svg|iframe|canvas|table)\b/i', $content)) {
            return true;
        }

        // Strip HTML tags
        $stripped = strip_tags($content);

        // Decode HTML entities (e.g., &nbsp;, &#160;)
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove regular whitespace, non-breaking spaces (U+00A0), zero-width spaces (U+200B), and control characters
        $cleaned = preg_replace('/[\s\x{00a0}\x{200b}]+/u', '', $decoded);

        return $cleaned !== '';
    }

    /**
     * Normalize <div> block tags (typically created by Chromium contenteditable on Enter)
     * into semantic line breaks (<br>) and inline containers (<span>) so multiline text
     * is never concatenated into a single line during HTML purification.
     *
     * @param string $html
     * @return string
     */
    public static function normalizeBlockElements(string $html): string
    {
        if (stripos($html, '<div') === false) {
            return $html;
        }

        // 1. Replace empty div blocks like <div><br></div> or <div></div> with <br>
        $html = preg_replace('/<div\b[^>]*>\s*(?:<br\s*\/?>)?\s*<\/div>/i', '<br>', $html);

        // 2. If string begins with <div>, preserve attributes as <span ...> without leading <br>
        $html = preg_replace('/^\s*<div\b([^>]*)>/i', '<span$1>', $html);

        // 3. Replace all subsequent opening <div ...> with <br><span ...>
        $html = preg_replace('/<div\b([^>]*)>/i', '<br><span$1>', $html);

        // 4. Replace closing </div> with </span>
        $html = preg_replace('/<\/div>/i', '</span>', $html);

        return $html;
    }

    /**
     * Normalize standalone raw newlines into <br> tags while preserving existing <br>
     * and block tag boundaries to prevent multiple breaks or line collapsing.
     * Collapses 3+ consecutive newlines/breaks to max 2 (<br><br> = 1 blank line).
     *
     * @param string $html
     * @return string
     */
    public static function normalizeNewlinesToBreaks(string $html): string
    {
        // 1. Standardize line endings
        $html = str_replace(["\r\n", "\r"], "\n", $html);

        // 2. Collapse 3+ newlines to max 2 newlines (\n\n = 1 blank line)
        $html = preg_replace("/\n{3,}/", "\n\n", $html);

        // 3. Remove newlines directly adjacent to existing <br> tags
        $html = preg_replace('/<br\s*\/?>\s*\n+/i', '<br>', $html);
        $html = preg_replace('/\n+\s*<br\s*\/?>/i', '<br>', $html);

        // 4. Remove newlines between block tag boundaries
        $html = preg_replace('/(<\/(?:p|div|li|ol|ul|tr|td|th|table|blockquote)>)\s*\n+/i', '$1', $html);
        $html = preg_replace('/\n+\s*(<(?:p|div|li|ol|ul|tr|td|th|table|blockquote)\b[^>]*>)/i', '$1', $html);

        // 5. Convert all remaining standalone \n into <br>
        $html = str_replace("\n", '<br>', $html);

        // 6. Collapse 3+ consecutive <br> tags (with optional spaces/entities) to max 2 <br> (<br><br> = 1 blank line)
        return preg_replace('/(?:<br\s*\/?>[\s\x{00a0}]*){3,}/ui', '<br><br>', $html);
    }

    /**
     * Normalize inline CSS formatting styles (font-weight, font-style, text-decoration)
     * into semantic HTML tags (<b>, <i>, <u>, <s>), while preserving text color.
     *
     * Ensures combined styles (e.g. Bold + Red Color) work simultaneously and consistently
     * across web views, DomPDF generation, WhatsApp output, and rich text editors.
     *
     * @param string $html
     * @return string
     */
    public static function normalizeStylesWithDom(string $html): string
    {
        if (stripos($html, 'style') === false) {
            return $html;
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//*[@style]');

        foreach ($nodes as $node) {
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $styleAttr = $node->getAttribute('style');
            if (!$styleAttr) {
                continue;
            }

            $styles = [];
            foreach (explode(';', $styleAttr) as $decl) {
                $parts = explode(':', $decl, 2);
                if (count($parts) === 2) {
                    $prop = strtolower(trim($parts[0]));
                    $val  = trim($parts[1]);
                    if ($prop !== '' && $val !== '') {
                        $styles[$prop] = $val;
                    }
                }
            }

            $needsBold = false;
            $needsItalic = false;
            $needsUnderline = false;
            $needsStrike = false;

            if (isset($styles['font-weight'])) {
                $fw = strtolower($styles['font-weight']);
                if (in_array($fw, ['bold', '700', '800', '900', 'bolder']) || (is_numeric($fw) && (int)$fw >= 600)) {
                    $needsBold = true;
                    unset($styles['font-weight']);
                }
            }

            if (isset($styles['font-style'])) {
                $fs = strtolower($styles['font-style']);
                if (in_array($fs, ['italic', 'oblique'])) {
                    $needsItalic = true;
                    unset($styles['font-style']);
                }
            }

            if (isset($styles['text-decoration'])) {
                $td = strtolower($styles['text-decoration']);
                if (str_contains($td, 'underline')) {
                    $needsUnderline = true;
                }
                if (str_contains($td, 'line-through')) {
                    $needsStrike = true;
                }
                unset($styles['text-decoration']);
            }

            if ($needsBold || $needsItalic || $needsUnderline || $needsStrike) {
                if ($node->hasChildNodes()) {
                    $frag = $dom->createDocumentFragment();
                    while ($node->firstChild) {
                        $frag->appendChild($node->firstChild);
                    }

                    $currentWrapper = $frag;

                    $appendSafely = static function (\DOMNode $parent, \DOMNode $child): void {
                        if ($child instanceof \DOMDocumentFragment && !$child->hasChildNodes()) {
                            return;
                        }
                        $parent->appendChild($child);
                    };

                    if ($needsStrike) {
                        $s = $dom->createElement('s');
                        $appendSafely($s, $currentWrapper);
                        $currentWrapper = $s;
                    }
                    if ($needsUnderline) {
                        $u = $dom->createElement('u');
                        $appendSafely($u, $currentWrapper);
                        $currentWrapper = $u;
                    }
                    if ($needsItalic) {
                        $i = $dom->createElement('i');
                        $appendSafely($i, $currentWrapper);
                        $currentWrapper = $i;
                    }
                    if ($needsBold) {
                        $b = $dom->createElement('b');
                        $appendSafely($b, $currentWrapper);
                        $currentWrapper = $b;
                    }

                    $appendSafely($node, $currentWrapper);
                }
            }

            if (isset($styles['color'])) {
                $node->setAttribute('style', 'color: ' . $styles['color'] . ';');
            } else {
                $node->removeAttribute('style');
            }
        }

        $root = $dom->getElementsByTagName('div')->item(0);
        if (!$root) {
            return $html;
        }

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return $result;
    }

    /**
     * Convert rich text content or HTML notes to clean plain text.
     * Replaces HTML line breaks (<br>, </p>, </div>, </li>) with clean line breaks or spaces,
     * strips all HTML markup, and decodes HTML entities.
     *
     * Ideal for tooltips (HTML title attribute), log messages, and plain-text summaries
     * so tags like "<br>" never leak into user-facing attribute tooltips.
     *
     * @param string|null $content
     * @param string $separator Line break separator ("\n" by default, or " " for single line)
     * @return string
     */
    public static function toPlainText(?string $content, string $separator = "\n"): string
    {
        if ($content === null || !self::hasVisibleContent($content)) {
            return '';
        }

        // 1. Normalize line endings
        $clean = str_replace(["\r\n", "\r"], "\n", $content);

        // 2. Replace non-breaking spaces and zero-width spaces
        $clean = self::normalizeSpaces($clean);

        // 3. Convert HTML line breaks and block element closings to separator
        $clean = preg_replace('/<br\s*\/?>/i', $separator, $clean);
        $clean = preg_replace('/<\/(p|div|li|tr|h[1-6])>/i', $separator, $clean);

        // 4. Strip all remaining HTML tags
        $stripped = strip_tags($clean);

        // 5. Decode HTML entities (e.g., &amp; -> &, &quot; -> ", &#039; -> ', etc.)
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 6. Clean redundant whitespace
        if ($separator === "\n") {
            $decoded = preg_replace("/[ \t]+/", ' ', $decoded);
            $decoded = preg_replace("/\n{3,}/", "\n\n", $decoded);
        } else {
            $decoded = preg_replace('/\s+/', ' ', $decoded);
        }

        return trim($decoded);
    }

    /**
     * Render safe HTML for Web views (show, price_form, preview_quotation).
     *
     * Automatically applies nl2br(e($content)) for legacy plain-text,
     * while preserving rich HTML tags without double-escaping.
     *
     * @param string|null $content
     * @return string
     */
    public static function renderHtml(?string $content): string
    {
        if ($content === null || !self::hasVisibleContent($content)) {
            return '';
        }

        $normalized = self::normalizeSpaces($content);

        if (self::isLegacyPlainText($normalized)) {
            // Collapse 3+ newlines to max 2 (\n\n = 1 blank line)
            $normalized = preg_replace("/\n{3,}/", "\n\n", $normalized);
            return nl2br(e($normalized));
        }

        $sanitized = self::sanitize($normalized) ?? '';
        return self::collapseLineBreaks($sanitized);
    }

    /**
     * Format a WhatsApp delimiter string ensuring delimiters touch non-whitespace core text.
     *
     * @param string $delimiter
     * @param string $inner
     * @return string
     */
    private static function formatDelimiter(string $delimiter, string $inner): string
    {
        if (trim($inner) === '') {
            return $inner;
        }

        $ltrimmed = ltrim($inner);
        $prefixLen = strlen($inner) - strlen($ltrimmed);
        $prefix = substr($inner, 0, $prefixLen);

        $core = rtrim($ltrimmed);
        $suffixLen = strlen($ltrimmed) - strlen($core);
        $suffix = $suffixLen > 0 ? substr($ltrimmed, -$suffixLen) : '';

        if ($core === '') {
            return $inner;
        }

        return $prefix . $delimiter . $core . $delimiter . $suffix;
    }

    /**
     * Convert rich HTML or plain text to WhatsApp Markdown.
     *
     * Converts:
     * - <b>, <strong> -> *text*
     * - <i>, <em> -> _text_
     * - <s>, <strike>, <del> -> ~text~
     * - <u> -> unwrapped text
     * - <ul><li> -> • text
     * - <ol><li> -> 1. text
     * - <p>, <br> -> newlines
     *
     * @param string|null $content
     * @return string
     */
    public static function toWhatsApp(?string $content): string
    {
        if ($content === null || !self::hasVisibleContent($content)) {
            return '';
        }

        // Normalize Windows/Mac linebreaks to Unix newlines
        $normalized = str_replace(["\r\n", "\r"], "\n", $content);

        // Replace non-breaking space entities with regular space
        $html = str_replace('&nbsp;', ' ', $normalized);

        // Normalize <br> variants to newline
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html);

        // Normalize inline CSS styles to semantic tags before walking DOM
        $html = self::normalizeStylesWithDom($html);

        // Parse HTML DOM with explicit UTF-8 encoding
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $walk = function (DOMNode $node, callable $walk) {
            $out = '';
            foreach ($node->childNodes as $child) {
                if ($child->nodeType === XML_TEXT_NODE) {
                    $out .= $child->textContent;
                } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                    $tag = strtolower($child->nodeName);
                    switch ($tag) {
                        case 'b':
                        case 'strong':
                            $inner = $walk($child, $walk);
                            $out .= self::formatDelimiter('*', $inner);
                            break;

                        case 'i':
                        case 'em':
                            $inner = $walk($child, $walk);
                            $out .= self::formatDelimiter('_', $inner);
                            break;

                        case 's':
                        case 'strike':
                        case 'del':
                            $inner = $walk($child, $walk);
                            $out .= self::formatDelimiter('~', $inner);
                            break;

                        case 'u':
                            // WhatsApp has no underline syntax; unwrap inner text
                            $out .= $walk($child, $walk);
                            break;

                        case 'p':
                        case 'div':
                            $inner = $walk($child, $walk);
                            $trimmed = trim($inner);
                            if ($trimmed !== '') {
                                if ($out !== '' && !str_ends_with($out, "\n")) {
                                    $out .= "\n";
                                }
                                $out .= $trimmed . "\n";
                            } elseif ($out !== '' && !str_ends_with($out, "\n\n")) {
                                $out .= "\n";
                            }
                            break;

                        case 'li':
                            $inner = $walk($child, $walk);
                            $trimmed = trim($inner);
                            if ($trimmed !== '') {
                                $parentTag = $child->parentNode ? strtolower($child->parentNode->nodeName) : '';
                                if ($parentTag === 'ul' || $parentTag === 'ol') {
                                    $out .= $trimmed;
                                } else {
                                    if ($out !== '' && !str_ends_with($out, "\n")) {
                                        $out .= "\n";
                                    }
                                    $out .= "• " . $trimmed . "\n";
                                }
                            }
                            break;

                        case 'ul':
                            if ($out !== '' && !str_ends_with($out, "\n")) {
                                $out .= "\n";
                            }
                            foreach ($child->childNodes as $li) {
                                if ($li->nodeType === XML_ELEMENT_NODE && strtolower($li->nodeName) === 'li') {
                                    $liText = trim($walk($li, $walk));
                                    if ($liText !== '') {
                                        $out .= "• " . $liText . "\n";
                                    }
                                }
                            }
                            break;

                        case 'ol':
                            if ($out !== '' && !str_ends_with($out, "\n")) {
                                $out .= "\n";
                            }
                            $idx = 1;
                            foreach ($child->childNodes as $li) {
                                if ($li->nodeType === XML_ELEMENT_NODE && strtolower($li->nodeName) === 'li') {
                                    $liText = trim($walk($li, $walk));
                                    if ($liText !== '') {
                                        $out .= $idx . ". " . $liText . "\n";
                                        $idx++;
                                    }
                                }
                            }
                            break;

                        default:
                            // Container tags like span, etc.
                            $out .= $walk($child, $walk);
                            break;
                    }
                }
            }
            return $out;
        };

        $result = $walk($dom->documentElement, $walk);

        // Decode HTML entities (e.g. &amp; -> &, &lt; -> <, &gt; -> >)
        $result = html_entity_decode($result, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Replace non-breaking spaces if any decoded (\xc2\xa0)
        $result = str_replace("\xc2\xa0", ' ', $result);

        // Strip trailing horizontal spaces before newlines
        $result = preg_replace('/[ \t]+\n/', "\n", $result);

        // Collapse multiple horizontal spaces to single space
        $result = preg_replace('/[ \t]{2,}/', ' ', $result);

        // Collapse 3+ newlines to max 2 newlines
        $result = preg_replace("/\n{3,}/", "\n\n", $result);

        return trim($result);
    }

    /**
     * Check whether a cleaned note line matches the hardcoded standard template notices
     * so boilerplate lines are deduplicated without dropping user-authored custom notes
     * (e.g. "- Harga dapat berubah setiap bulan mengikuti Kurs").
     */
    private static function isStandardTemplateNote(string $cleanText): bool
    {
        $normalized = preg_replace('/\s+/u', ' ', trim(self::normalizeSpaces($cleanText), " \t\n\r\0\x0B.,;:"));
        if ($normalized === '') {
            return true;
        }

        return (bool) preg_match('/^harga\s+dapat\s+berubah(?:\s+sewaktu[-\s]?waktu)?\s+tanpa\s+pemberitahuan(?:\s+(?:terlebih\s+dahulu|sebelumnya))?$/iu', $normalized)
            || (bool) preg_match('/^(?:mohon\s+)?(?:untuk\s+)?(?:menanyakan|tanyakan)\s+stok(?:\s+dan\s+warna)?\s+terlebih\s+dahulu\s+sebelum\s+mengirim(?:kan)?\s+po$/iu', $normalized);
    }

    /**
     * Parse and extract custom notes into distinct note lines.
     *
     * Supports both HTML elements (<div>, <p>, <br>, <li>, etc.) and
     * plain-text newlines (\r\n, \n) while excluding only exact standard
     * template boilerplate lines.
     *
     * @param string|null $notes
     * @return array<int, string>
     */
    public static function extractCustomNotes(?string $notes): array
    {
        if ($notes === null || trim($notes) === '') {
            return [];
        }

        $raw = trim($notes);

        // Disentangle glued bullet points like "mengikat- Harga" or "mengikat - Harga"
        $raw = preg_replace('/(?<=[^\s\->])\s*-\s+([A-Za-z0-9])/u', "\n- $1", $raw);

        if (self::isLegacyPlainText($raw)) {
            $rawLines = preg_split('/\r\n|\r|\n/', $raw);
        } else {
            // Normalize line breaks and non-breaking spaces
            $html = str_replace(["\r\n", "\r"], "\n", $raw);
            $html = str_replace('&nbsp;', ' ', $html);

            // Replace breaks and closing block tags with newlines
            $html = preg_replace('/<br\s*\/?>/i', "\n", $html);
            $html = preg_replace('/<\/(?:p|div|li|ol|ul|h[1-6]|tr|blockquote)>/i', "\n", $html);

            // Strip container/block tags but preserve inline formatting (b, strong, i, em, u, s)
            $html = preg_replace('/<(?:p|div|li|ol|ul|h[1-6]|tr|td|th|table|tbody|thead|blockquote)\b[^>]*>/i', '', $html);

            $rawLines = explode("\n", $html);
        }

        $lines = [];
        foreach ($rawLines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            // Extract decoded plain text for standard template exclusion checking
            $decodedPlain = html_entity_decode(self::normalizeSpaces(strip_tags($trimmed)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $textOnly = strtolower(trim($decodedPlain));
            $clean = trim(ltrim($textOnly, "-•*\t\n\r\0\x0B "));

            if ($clean === '' || self::isStandardTemplateNote($clean)) {
                continue;
            }

            // Normalize bullet prefix: strip leading bullet markers if present, then prefix with '- '
            $bulletStripped = preg_replace('/^((?:<[^>]+>\s*)*)(?:[•\*]\s*|-\s*)/u', '$1', $trimmed);
            $lines[] = '- ' . trim($bulletStripped);
        }

        return $lines;
    }

    /**
     * Alias for extractCustomNotes.
     *
     * @param string|null $notes
     * @return array<int, string>
     */
    public static function parseCustomNotes(?string $notes): array
    {
        return self::extractCustomNotes($notes);
    }

    /**
     * Collapse excessive line breaks, empty paragraph/div blocks, and non-breaking spaces.
     * Ensures any gap never exceeds exactly 1 blank line (<br><br> = 1 visual empty line),
     * regardless of whether &nbsp;, <span>&nbsp;</span>, or multiple enters were entered.
     *
     * @param string $html
     * @return string
     */
    public static function collapseLineBreaks(string $html): string
    {
        // 1. Normalize all non-breaking spaces and whitespace entities
        $html = preg_replace('/&(?:amp;)?nbsp;?|&#160;?|&#xA0;?|&ensp;?|&emsp;?/i', ' ', $html);
        $html = str_replace(["\xc2\xa0", "\u{00a0}", "\u{200b}", "\u{feff}"], ' ', $html);

        // 2. Remove empty inline tags that sit between breaks (e.g. <br><span> </span><br>)
        while (preg_match('/<(?:span|b|strong|i|em|u|font)\b[^>]*>\s*<\/(?:span|b|strong|i|em|u|font)>/i', $html)) {
            $html = preg_replace('/<(?:span|b|strong|i|em|u|font)\b[^>]*>\s*<\/(?:span|b|strong|i|em|u|font)>/i', '', $html);
        }

        // 3. Normalize empty block tags like <p> </p> or <p><br></p> or <div><br></div> into <br>
        $html = preg_replace('/<(?:p|div)\b[^>]*>\s*(?:<br\s*\/?>)?\s*<\/(?:p|div)>/i', '<br>', $html);

        // 4. Collapse 3+ consecutive <br> tags (with optional spaces/entities between them) to max 2 <br> (<br><br> = 1 blank line)
        $html = preg_replace('/(?:<br\s*\/?>\s*){3,}/i', '<br><br>', $html);

        return $html;
    }

    /**
     * Render HTML formatted specifically for DomPDF inside the .pdf-rich-text container.
     *
     * @param string|null $content
     * @return string
     */
    public static function renderPdfHtml(?string $content): string
    {
        if ($content === null || trim($content) === '') {
            return '';
        }

        $rendered = self::renderHtml($content);
        if ($rendered === '') {
            return '';
        }

        return '<div class="pdf-rich-text">' . self::collapseLineBreaks($rendered) . '</div>';
    }
}
