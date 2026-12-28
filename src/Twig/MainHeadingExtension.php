<?php

declare(strict_types=1);

namespace App\Twig;

use App\Templating\MainHeading;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class MainHeadingExtension extends AbstractExtension
{
    public function __construct(private readonly MainHeading $mainHeading) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('app_main_heading', $this->mainHeading->apply(...), ['is_safe' => ['html']]),
        ];
    }
}
