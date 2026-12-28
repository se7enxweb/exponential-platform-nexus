<?php

declare(strict_types=1);

namespace App\OpenGraph;

use eZ\Publish\Core\FieldType\XmlText\Value as XmlTextValue;
use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Netgen\Bundle\OpenGraphBundle\Handler\ContentAware;
use Netgen\Bundle\OpenGraphBundle\Handler\HandlerInterface;

/**
 * Makes a tag of a rich text field, also when the field is an XML text field.
 *
 * The texts are rich text in the platform's own database, and XML text in a database shared with Exponential.
 */
final class RichTextHandler implements HandlerInterface, ContentAware
{
    private Content $content;

    public function __construct(
        private readonly ContentAware&HandlerInterface $richTextHandler,
        private readonly ContentAware&HandlerInterface $xmlTextHandler,
    ) {}

    public function setContent(Content $content): void
    {
        $this->content = $content;
    }

    /**
     * @param mixed[] $params
     */
    public function getMetaTags(string $tagName, array $params = []): array
    {
        // The first parameter is the identifier of the field, or a list of them
        $identifier = (array) ($params[0] ?? []);
        $value = $identifier === [] ? null : $this->content->getFieldValue((string) reset($identifier));

        $handler = $value instanceof XmlTextValue ? $this->xmlTextHandler : $this->richTextHandler;
        $handler->setContent($this->content);

        return $handler->getMetaTags($tagName, $params);
    }
}
