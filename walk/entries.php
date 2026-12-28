<?php // the entries of Platform Legacy v4.6.23.17 for php-http/client-common
$c = json_decode(file_get_contents('composer.json')); $id = 'PKSA-w7t4-dwnw-cpj2'; $why = 'Fixed in php-http/client-common 2.7.5';
$c->conflict = $c->conflict ?? new stdClass; $c->conflict->{'php-http/client-common'} = '<2.7.5 || 2.8.0';
$c->config->audit->ignore->$id = $why; $c->config->policy->advisories->{'ignore-id'}->$id = $why;
file_put_contents('composer.json', json_encode($c, 448) . "\n");
