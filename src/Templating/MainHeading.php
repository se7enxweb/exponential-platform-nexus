<?php

declare(strict_types=1);

namespace App\Templating;

use function html_entity_decode;
use function htmlspecialchars;
use function mb_strtolower;
use function preg_match;
use function preg_replace;
use function preg_replace_callback;
use function strip_tags;
use function strlen;
use function substr;
use function trim;

use const ENT_QUOTES;
use const ENT_SUBSTITUTE;
use const PREG_OFFSET_CAPTURE;

/**
 * Gives a page exactly one main heading.
 *
 * The blocks of a layout do not know each other: three hero components print three main headings, a front page
 * without a title block prints none. Exponential prints the name of the page as the main heading, hidden from view,
 * in every layout. Here it is added when no heading of the page is its title already, and every other main heading
 * becomes a heading of the second level. The site styles headings by class, so nothing changes its look.
 */
final class MainHeading
{
    /** Scripts, comments and form values hold text, not headings */
    private const OPAQUE = '<!--.*?-->|<(?<element>script|style|template|textarea)\b.*?</\k<element>\s*>';

    private const TITLE_CLASS = '/\bclass\s*=\s*(["\'])(?:[^"\']*\s)?full-page-title(?:\s[^"\']*)?\1/i';

    /**
     * @param string|null $pageName Name of the page, null if it is not known (the first main heading is kept then)
     */
    public function apply(string $html, ?string $pageName = null): string
    {
        $pageName = trim((string) $pageName);
        $kept = $this->findTitle($html, $pageName);

        if ($kept === null && $pageName !== '') {
            $heading = '<h1 class="visually-hidden">' . htmlspecialchars($pageName, ENT_QUOTES | ENT_SUBSTITUTE) . '</h1>';
            $withHeading = $this->insert($html, $heading);

            if ($withHeading === null) {
                // Not a page of the site's layouts: the first heading stays what it is
                $kept = 0;
            } else {
                $html = $withHeading;
                $kept = $this->findTitle($html, $pageName);
            }
        }

        $index = 0;

        return $this->replaceHeadings(
            $html,
            static function (array $match) use (&$index, $kept): string {
                return $index++ === ($kept ?? 0) ? $match[0] : '<h2' . $match['attributes'] . '>' . $match['text'] . '</h2>';
            },
        );
    }

    /**
     * Returns the position of the heading which is the title of the page: one with the class of a page title, or
     * one with the name of the page as its text.
     */
    private function findTitle(string $html, string $pageName): ?int
    {
        $byName = null;
        $byClass = null;
        $index = 0;

        $this->replaceHeadings(
            $html,
            function (array $match) use (&$byName, &$byClass, &$index, $pageName): string {
                if (preg_match(self::TITLE_CLASS, $match['attributes']) === 1) {
                    $byClass ??= $index;
                } elseif ($pageName !== '' && $this->normalize($match['text']) === $this->normalize(htmlspecialchars($pageName))) {
                    $byName ??= $index;
                }

                ++$index;

                return $match[0];
            },
        );

        return $byClass ?? $byName;
    }

    /**
     * @param callable(array<int|string, string>): string $callback
     */
    private function replaceHeadings(string $html, callable $callback): string
    {
        $result = preg_replace_callback(
            '~(?<opaque>' . self::OPAQUE . ')|<h1\b(?<attributes>[^>]*)>(?<text>.*?)</h1\s*>~is',
            static fn (array $match): string => $match['opaque'] !== '' ? $match[0] : $callback($match),
            $html,
        );

        // Null if the page is too long for the limits of the regular expressions
        return $result ?? $html;
    }

    private function insert(string $html, string $heading): ?string
    {
        foreach (['~<main\b[^>]*>~i', '~<div id="main"[^>]*>~i'] as $pattern) {
            if (preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE) === 1) {
                $position = $match[0][1] + strlen($match[0][0]);

                return substr($html, 0, $position) . $heading . substr($html, $position);
            }
        }

        return null;
    }

    private function normalize(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }
}
