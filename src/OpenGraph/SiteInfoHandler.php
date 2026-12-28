<?php

declare(strict_types=1);

namespace App\OpenGraph;

use Netgen\Bundle\IbexaSiteApiBundle\NamedObject\Provider;
use Netgen\Bundle\OpenGraphBundle\Handler\HandlerInterface;

/**
 * Leaves out a tag made of a field of the site info when the site info, or the value of the field, is missing.
 */
final class SiteInfoHandler implements HandlerInterface
{
    public function __construct(
        private readonly HandlerInterface $handler,
        private readonly Provider $namedObjectProvider,
        private readonly string $fieldIdentifier,
    ) {}

    /**
     * @param mixed[] $params
     */
    public function getMetaTags(string $tagName, array $params = []): array
    {
        $content = $this->namedObjectProvider->getLocation('site_info')->content;
        $hasValue = $content->hasField($this->fieldIdentifier) && !$content->getField($this->fieldIdentifier)->isEmpty();

        // The first parameter is the value to use without the field
        return $hasValue || ($params[0] ?? '') !== '' ? $this->handler->getMetaTags($tagName, $params) : [];
    }
}
