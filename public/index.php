<?php

use App\Kernel;
use Ibexa\Bundle\HttpCache\AppCache;
use Symfony\Component\HttpFoundation\Request;

// Messages of PHP about packages that are loaded before the error handler go to the log of PHP,
// not into the page or the output: there they would come first, and no session could start.
ini_set('display_errors', '0');

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context) {
    $kernel = new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);

    // APP_HTTP_CACHE=1 puts Symfony's HTTP cache proxy (AppCache) in front of the kernel.
    // Off by default; leave it off when Varnish or another reverse proxy does the caching.
    if (filter_var($context['APP_HTTP_CACHE'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        Request::enableHttpMethodParameterOverride();

        return new AppCache($kernel);
    }

    return $kernel;
};
