<?php // a repository with the next version of a package of the lock file, which also requires the stand-in
[, $lock, $name, $version, $dir] = $argv; $j = json_decode(file_get_contents($lock), true);
foreach ($j['packages'] as $p) if ($p['name'] === $name) { $p['version'] = $version; unset($p['version_normalized']); $p['require']['walk/validator-provide'] = '~3.2.7'; $found = $p; }
if (!isset($found)) { fwrite(STDERR, "$name is not in $lock\n"); exit(1); }
$c = json_decode(file_get_contents('composer.json'), true);
$r = isset($c['repositories']) ? array_values($c['repositories']) : [];
array_unshift($r, ['type' => 'path', 'url' => $dir], ['type' => 'package', 'package' => $found]); $c['repositories'] = $r;
file_put_contents('composer.json', preg_replace('/": \[\]/', '": {}', json_encode($c, 448)));
