<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allow-list HTML cleaning for admin/AI-written rich text (KB articles, help articles, partner terms).
 * Keeps simple formatting, links and images; drops scripts, event handlers and javascript: URLs.
 */
final class SafeHtml
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        self::$sanitizer ??= new HtmlSanitizer(
            (new HtmlSanitizerConfig())
                ->allowElement('p')->allowElement('br')->allowElement('hr')
                ->allowElement('ul')->allowElement('ol')->allowElement('li')
                ->allowElement('strong')->allowElement('b')->allowElement('em')->allowElement('i')->allowElement('u')
                ->allowElement('code')->allowElement('pre')->allowElement('blockquote')
                ->allowElement('h2')->allowElement('h3')->allowElement('h4')
                ->allowElement('table')->allowElement('thead')->allowElement('tbody')->allowElement('tr')
                ->allowElement('th', ['colspan', 'rowspan'])->allowElement('td', ['colspan', 'rowspan'])
                ->allowElement('a', ['href', 'title', 'target', 'rel'])
                ->allowElement('img', ['src', 'alt', 'width', 'height', 'loading'])
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowMediaSchemes(['https', 'http'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(500_000)
        );

        // The parser reads in blocks and breaks a letter that falls on their border ("НДС" => "\u{FFFD}ДС").
        // As numeric entities every letter is plain ASCII on the way in; it comes out as normal text.
        return self::$sanitizer->sanitize(mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'));
    }
}
