<?php

/*
 * Every stable problem code the API throws has a title in ps, fa and en
 * (RFC 9457 "title"; CLAUDE.md: no hardcoded user-facing strings).
 */
it('has a title in every locale for every thrown problem code', function () {
    $root = dirname(__DIR__, 2);
    $codes = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() === 'php') {
            preg_match_all("/ProblemException::make\(\s*\d{3}\s*,\s*'([A-Z0-9_]+)'/", file_get_contents($f->getPathname()), $m);
            array_push($codes, ...$m[1]);
        }
    }
    $codes = array_values(array_unique($codes));
    expect(count($codes))->toBeGreaterThan(50);
    foreach (['ps', 'fa', 'en'] as $locale) {
        $titles = require $root."/lang/{$locale}/problems.php";
        expect(array_values(array_diff($codes, array_keys($titles))))->toBe([], "missing {$locale} titles");
    }
});
