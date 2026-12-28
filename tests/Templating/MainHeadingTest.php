<?php

declare(strict_types=1);

namespace App\Tests\Templating;

use App\Templating\MainHeading;
use PHPUnit\Framework\TestCase;

final class MainHeadingTest extends TestCase
{
    /**
     * @dataProvider providePages
     */
    public function testPageHasOneMainHeading(string $html, ?string $pageName, string $expected): void
    {
        self::assertSame($expected, (new MainHeading())->apply($html, $pageName));
    }

    /**
     * @return iterable<string, array{string, string|null, string}>
     */
    public static function providePages(): iterable
    {
        yield 'no heading' => [
            '<header></header><main class="a"><p>Text</p></main>',
            'Fit & Healthy',
            '<header></header><main class="a"><h1 class="visually-hidden">Fit &amp; Healthy</h1><p>Text</p></main>',
        ];
        yield 'page without a layout' => [
            '<div id="main"><p>Text</p></div>',
            'Video',
            '<div id="main"><h1 class="visually-hidden">Video</h1><p>Text</p></div>',
        ];
        yield 'title of the page' => [
            '<main><h1 class="full-page-title"><span>Ten "terms"</span></h1></main>',
            'Terms',
            '<main><h1 class="full-page-title"><span>Ten "terms"</span></h1></main>',
        ];
        yield 'block with the name of the page' => [
            "<main><h1 class=\"title\">\n Healthy  Eating\n</h1><h1 class=\"title\">Other</h1></main>",
            'Healthy eating',
            "<main><h1 class=\"title\">\n Healthy  Eating\n</h1><h2 class=\"title\">Other</h2></main>",
        ];
        yield 'name with an entity' => [
            '<main><h1>Fit &amp; Healthy</h1></main>',
            'Fit & Healthy',
            '<main><h1>Fit &amp; Healthy</h1></main>',
        ];
        yield 'components' => [
            '<main><h1 class="title">Hero</h1><h2>Two</h2><h1 class="title">Hero</h1></main>',
            'Showcase',
            '<main><h1 class="visually-hidden">Showcase</h1><h2 class="title">Hero</h2><h2>Two</h2><h2 class="title">Hero</h2></main>',
        ];
        yield 'component before the title' => [
            '<main><h1 class="title">Hero</h1><h1 class="full-page-title">Title</h1></main>',
            'Title',
            '<main><h2 class="title">Hero</h2><h1 class="full-page-title">Title</h1></main>',
        ];
        yield 'page without content' => [
            '<main><h1>Login</h1><h1>Register</h1></main>',
            null,
            '<main><h1>Login</h1><h2>Register</h2></main>',
        ];
        yield 'no place for a heading' => ['<p><h1>A</h1></p>', 'B', '<p><h1>A</h1></p>'];
        yield 'text which is not a heading' => [
            '<main><h1>A</h1><script>x = "<h1>A</h1>";</script><!-- <h1>A</h1> --><textarea><h1>A</h1></textarea></main>',
            'A',
            '<main><h1>A</h1><script>x = "<h1>A</h1>";</script><!-- <h1>A</h1> --><textarea><h1>A</h1></textarea></main>',
        ];
        yield 'empty page' => ['', 'A', ''];
    }
}
