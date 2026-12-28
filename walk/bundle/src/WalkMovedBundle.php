<?php

namespace Walk\MovedBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

class WalkMovedBundle extends Bundle
{
    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}
