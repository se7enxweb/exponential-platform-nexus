<?php // offers one commit of a package under its next version, as a release of it would be
[, $name, $version, $commit] = $argv; $h = "Authorization: Bearer " . getenv('GH_TOKEN') . "\r\nUser-Agent: ci\r\nAccept: application/vnd.github.raw";
$p = json_decode(file_get_contents("https://api.github.com/repos/$name/contents/composer.json?ref=$commit", false, stream_context_create(['http' => ['header' => $h]])), true);
if (($p['name'] ?? '') !== $name) { fwrite(STDERR, "no composer.json of $name\n"); exit(1); }
foreach (['repositories', 'config', 'scripts', 'require-dev', 'autoload-dev', 'minimum-stability', 'prefer-stable'] as $k) unset($p[$k]);
$p['version'] = $version; $p['source'] = ['type' => 'git', 'url' => "https://github.com/$name.git", 'reference' => $commit];
$p['dist'] = ['type' => 'zip', 'url' => "https://api.github.com/repos/$name/zipball/$commit", 'reference' => $commit];
$c = json_decode(file_get_contents('composer.json')); $r = array_values((array) ($c->repositories ?? []));
array_unshift($r, ['type' => 'package', 'package' => $p]); $c->repositories = $r;
file_put_contents('composer.json', json_encode($c, 448) . "\n"); echo "$name $version = $commit, requires ", json_encode($p['require']), "\n";
