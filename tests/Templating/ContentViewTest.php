<?php

declare(strict_types=1);

namespace App\Tests\Templating;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;

final class ContentViewTest extends TestCase
{
    private const PROJECT_DIR = __DIR__ . '/../..';

    /**
     * Exponential shows a page for these classes, or for every class: a visitor must not land on another page.
     */
    public function testOnlyPartsOfAPageRedirect(): void
    {
        $views = $this->getContentViews()['full'];
        $redirects = \array_filter($views, static fn (array $view): bool => isset($view['redirect']));

        self::assertSame(['part_of_page'], \array_keys($redirects));
        self::assertSame('@=location.parent', $redirects['part_of_page']['redirect']['target']);
        self::assertSame(
            ['Identifier\ContentType' => ['ng_container', 'ng_person']],
            $redirects['part_of_page']['match'],
        );

        self::assertSame('match_all', \array_key_last($views));
        self::assertSame('@ibexadesign/content/views/full.html.twig', $views['match_all']['template']);
    }

    /**
     * @dataProvider provideViewTypes
     */
    public function testTemplatesExist(string $viewType): void
    {
        foreach ($this->getContentViews()[$viewType] as $name => $view) {
            if (!\str_starts_with($view['template'] ?? '', '@ibexadesign/')) {
                continue;
            }

            foreach ((array) ($view['match']['Identifier\ContentType'] ?? [$name]) as $contentType) {
                self::assertFileExists(
                    \strtr($view['template'], [
                        '@ibexadesign' => self::PROJECT_DIR . '/templates/themes/app',
                        '{content_type}' => $contentType,
                    ]),
                );
            }
        }
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideViewTypes(): iterable
    {
        yield ['full'];
        yield ['line'];
        yield ['product_card'];
    }

    public function testFullViewsHaveNoInlineStyles(): void
    {
        $templates = (new Finder())->files()->name('*.twig')
            ->in(self::PROJECT_DIR . '/templates/themes/app/content/views')
            ->path(['~^full~', '~^line/(comment|review)~', '~^product_card~']);

        foreach ($templates as $template) {
            self::assertDoesNotMatchRegularExpression('/\sstyle=|<style\b/', $template->getContents(), $template->getRelativePathname());
        }
    }

    /**
     * The generic view prints every other field: these are not for visitors, Exponential leaves them out as well.
     */
    public function testGenericViewLeavesOutPrivateFields(): void
    {
        $template = (string) file_get_contents(self::PROJECT_DIR . '/templates/themes/app/content/views/full.html.twig');

        self::assertSame(1, preg_match('/{% set hidden_types = \\[(.*?)\\] %}/s', $template, $matches));
        preg_match_all("/'(\\w+)'/", $matches[1], $hiddenTypes);

        foreach ([
            'ezuser',
            'ezpassword',
            'ezemail',
            'ezsubtreesubscription',
            'sevenxauthentication2fa',
            'cjwnewsletterlist',
            'cjwnewsletterlistvirtual',
            'cjwnewsletteredition',
            'cjwnewslettersubscription',
            'eznewsletter',
            'xrowmetadata',
        ] as $fieldType) {
            self::assertContains($fieldType, $hiddenTypes[1]);
        }

        self::assertStringContainsString("field.fieldTypeIdentifier == 'ezauthor'", $template, 'The field template of the platform links the e-mail address of an author');
    }

    /**
     * The platform shows the shop fields of Exponential, it does not sell.
     */
    public function testProductShowsShopFieldsWithoutBasket(): void
    {
        $template = (string) \file_get_contents(
            self::PROJECT_DIR . '/templates/themes/app/content/views/full/product.html.twig',
        );

        self::assertStringContainsString("['price', 'additional_options', 'rating', 'specifications']", $template);
        self::assertStringNotContainsString('<form', $template);
        self::assertStringNotContainsString('<button', $template);
    }

    /**
     * The markup of a field is escaped when it is assigned to a variable, and shown as text then.
     */
    public function testMarkupOfFieldsIsNotAssigned(): void
    {
        $templates = (new Finder())->files()->name('*.twig')->in(self::PROJECT_DIR . '/templates/themes/app/content/views');

        foreach ($templates as $template) {
            self::assertDoesNotMatchRegularExpression('/\{%\s*set\s+\w+\s*=\s*ng_render_field\(/', $template->getContents(), $template->getRelativePathname());
        }
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function getContentViews(): array
    {
        $config = Yaml::parseFile(self::PROJECT_DIR . '/config/app/prepends/ibexa/content_view.yaml');

        return $config['system']['frontend_group']['ng_content_view'];
    }
}
