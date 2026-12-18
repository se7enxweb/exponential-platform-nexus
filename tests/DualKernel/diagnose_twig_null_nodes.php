<?php

/**
 * Diagnostic for CI only: makes Twig's NodeTraverser report the class and template of a
 * node whose child list is null, then lets the cache clear run again. Usage:
 *   php tests/DualKernel/diagnose_twig_null_nodes.php && php bin/console cache:clear
 */

declare(strict_types=1);

$file = dirname(__DIR__, 2) . '/vendor/twig/twig/src/NodeTraverser.php';
$code = (string) file_get_contents($file);
$probe = "\$probe = (fn () => \$this->nodes)->call(\$node); if (!\\is_array(\$probe)) { fwrite(STDERR, 'TWIG NULL NODES: ' . \\get_class(\$node) . ' in ' . (\$node->getSourceContext()?->getName() ?? '?') . ' line ' . \$node->getTemplateLine() . PHP_EOL); }\n        foreach (\$node->getNodes() as \$k => \$n) {";
if (!str_contains($code, 'TWIG NULL NODES')) {
    $code = str_replace('foreach ($node->getNodes() as $k => $n) {', $probe, $code, $count);
    file_put_contents($file, $code);
    echo "patched $count place(s)\n";
}
