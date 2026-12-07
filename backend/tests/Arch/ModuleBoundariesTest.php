<?php

/*
 * Module boundaries (CLAUDE.md conventions): a module may reference another module only
 * through its Contracts\ or Events\ namespace. Shared is the kernel and usable everywhere,
 * but Shared itself must not depend on any business module.
 */

function moduleFiles(): array
{
    $root = dirname(__DIR__, 2).'/app/Modules';
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() === 'php') {
            $rel = substr($f->getPathname(), strlen($root) + 1);
            $out[] = [explode('/', $rel)[0], $f->getPathname(), $rel];
        }
    }

    return $out;
}

it('keeps cross-module references to Contracts and Events only', function () {
    $violations = [];
    foreach (moduleFiles() as [$module, $path, $rel]) {
        preg_match_all('/App\\\\Modules\\\\(\w+)\\\\(\w+)/', file_get_contents($path), $m, PREG_SET_ORDER);
        foreach ($m as [$full, $target, $area]) {
            if ($target === $module) {
                continue;
            }
            if ($module === 'Shared') {
                $violations[] = "$rel → $full (Shared kernel must not depend on modules)";
            } elseif ($target !== 'Shared' && ! in_array($area, ['Contracts', 'Events'], true)) {
                $violations[] = "$rel → $full";
            }
        }
    }
    expect($violations)->toBe([]);
});

it('uses no legacy App\\Models namespace', function () {
    expect(is_dir(dirname(__DIR__, 2).'/app/Models'))->toBeFalse();
});

arch('no debugging leftovers')->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'die', 'exit'])->not->toBeUsed();

arch('controllers are not invoked from domain services')
    ->expect('App\Modules\Identity\Services')->not->toUse('App\Modules\Identity\Http');

arch('contracts are interfaces or value objects only')
    ->expect('App\Modules\Geography\Contracts')->toBeInterfaces()->ignoring(['App\Modules\Geography\Contracts\ProvinceData', 'App\Modules\Geography\Contracts\ZoneData']);

arch('no float casts on money-like columns are possible yet — guard against env() outside config')
    ->expect('env')->not->toBeUsed()->ignoring('config');
