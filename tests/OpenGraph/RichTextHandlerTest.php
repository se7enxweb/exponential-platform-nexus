<?php

declare(strict_types=1);

namespace App\Tests\OpenGraph;

use App\OpenGraph\RichTextHandler;
use DOMDocument;
use eZ\Publish\Core\FieldType\XmlText\Value as XmlTextValue;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Core\Helper\FieldHelper;
use Ibexa\FieldTypeRichText\FieldType\RichText\Value as RichTextValue;
use Netgen\Bundle\OpenGraphBundle\Handler\FieldType\RichText;
use Netgen\Bundle\OpenGraphBundle\Handler\FieldType\XmlText;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\OpenGraph\RichTextHandler
 */
final class RichTextHandlerTest extends TestCase
{
    /**
     * @dataProvider provideTagIsMadeOfBothKindsOfTextCases
     *
     * @param string|string[] $identifier
     */
    public function testTagIsMadeOfBothKindsOfText(object $value, string|array $identifier): void
    {
        $content = $this->createMock(Content::class);
        $content->method('getFieldValue')->with('full_intro')->willReturn($value);
        $content->method('getField')->with('full_intro')->willReturn(
            new Field(['fieldDefIdentifier' => 'full_intro', 'value' => $value]),
        );
        $fieldHelper = $this->createMock(FieldHelper::class);
        $fieldHelper->method('isFieldEmpty')->willReturn(false);

        $handler = new RichTextHandler(new RichText($fieldHelper), new XmlText($fieldHelper));
        $handler->setContent($content);
        $tags = $handler->getMetaTags('og:description', [$identifier]);

        self::assertCount(1, $tags);
        self::assertSame('og:description', $tags[0]->getTagName());
        self::assertSame('The intro', $tags[0]->getTagValue());
    }

    /**
     * @return iterable<string, array{object, string|string[]}>
     */
    public static function provideTagIsMadeOfBothKindsOfTextCases(): iterable
    {
        $document = new DOMDocument();
        $document->loadXML('<?xml version="1.0" encoding="UTF-8"?><section xmlns="http://docbook.org/ns/docbook" version="5.0-variant ezpublish-1.0"><para>The intro</para></section>');
        $richText = new RichTextValue($document);
        $xmlText = new XmlTextValue('<?xml version="1.0" encoding="utf-8"?><section><paragraph>The intro</paragraph></section>');

        yield 'rich text' => [$richText, 'full_intro'];

        yield 'XML text' => [$xmlText, 'full_intro'];

        yield 'list of fields' => [$xmlText, ['full_intro']];
    }
}
