<?php

declare(strict_types=1);

/**
 * Roster requires Keystone 3, Keen 3 and Impex 3 of the suite: Keen records
 * its changes and serves its history, and its CSV import and export run on
 * Impex. Cortex 3 picks Roster up on its own, so it is only suggested, and a
 * development dependency for tests/Cortex.
 *
 * @return array<string, mixed>
 */
function rosterComposer(): array
{
    /** @var array<string, mixed> $composer */
    $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

    return $composer;
}

/**
 * The suite packages of a composer.json section, with their constraints,
 * sorted by name.
 *
 * @return array<string, string>
 */
function rosterSuitePackages(string $section): array
{
    /** @var array<string, string> $packages */
    $packages = array_filter(
        (array) (rosterComposer()[$section] ?? []),
        fn (string $package): bool => str_starts_with($package, 'refactor-circus/'),
        ARRAY_FILTER_USE_KEY,
    );

    ksort($packages);

    return $packages;
}

it('requires Impex 3, Keen 4 and Keystone 3 and no other suite package', function (): void {
    expect(rosterSuitePackages('require'))->toBe([
        'refactor-circus/impex' => '^3.0',
        'refactor-circus/keen' => '^4.0',
        'refactor-circus/keystone' => '^3.0',
    ])
        ->and(array_keys((array) rosterComposer()['require']))->toContain('php', 'laravel/framework', 'laravel/mcp');
});

it('needs Cortex 3 only to test against it, and neither Keen nor Impex as a development dependency', function (): void {
    expect(rosterSuitePackages('require-dev'))->toHaveKey('refactor-circus/cortex', '^3.0')
        ->not->toHaveKeys(['refactor-circus/keen', 'refactor-circus/impex'])
        ->and(rosterSuitePackages('require'))->not->toHaveKey('refactor-circus/cortex');
});

it('aliases main as the 3.0 branch', function (): void {
    expect(rosterComposer()['extra']['branch-alias']['dev-main'] ?? null)->toBe('3.0.x-dev');
});

it('neither requires, suggests nor conflicts with Atrium', function (): void {
    $composer = rosterComposer();

    expect((array) $composer['require-dev'])->not->toHaveKey('refactor-circus/atrium')
        ->and((array) $composer['suggest'])->not->toHaveKey('refactor-circus/atrium')
        ->and($composer)->not->toHaveKey('conflict');
});

it('has no Atrium VCS repository', function (): void {
    $urls = array_column((array) rosterComposer()['repositories'], 'url');

    expect($urls)->not->toContain('https://github.com/Refactor-Circus/Atrium.git');
});

it('suggests only Cortex', function (): void {
    expect(array_keys((array) rosterComposer()['suggest']))->toBe(['refactor-circus/cortex']);
});

it('suggests no SSO vendor library', function (): void {
    expect((array) rosterComposer()['suggest'])
        ->not->toHaveKeys(['laravel/socialite', 'socialiteproviders/saml2', 'firebase/php-jwt', 'socialiteproviders/microsoft-azure']);
});

it('names no Guardian package anywhere', function (): void {
    // A role store or SSO package plugs into Keystone's contracts and
    // Roster's seams without Roster naming it.
    expect((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'))
        ->not->toContain('refactor-circus/guardian');
});

it('no longer needs the SSO vendor libraries for its own tests', function (): void {
    expect((array) rosterComposer()['require-dev'])
        ->not->toHaveKeys(['laravel/socialite', 'socialiteproviders/saml2', 'firebase/php-jwt', 'socialiteproviders/microsoft-azure']);
});

it('declares its Atrium front-end module, and no Atrium plugin', function (): void {
    // `extra.atrium` is the JS module's declaration Atrium reads from
    // installed.json; it is not a dependency on Atrium.
    expect((array) rosterComposer()['extra'])->toHaveKey('laravel')
        ->and(rosterComposer()['extra']['atrium'] ?? null)->toBe([
            'key' => 'roster',
            'scripts' => ['dist/atrium/atrium.js'],
            'styles' => ['dist/atrium/atrium.css'],
            'integration' => 'dist/atrium/integration.json',
        ]);
});

it('neither requires nor suggests PennantPlus', function (): void {
    expect((array) rosterComposer()['require'])->not->toHaveKey('refactor-circus/pennantplus')
        ->and((array) rosterComposer()['require-dev'])->not->toHaveKey('refactor-circus/pennantplus')
        ->and((array) rosterComposer()['suggest'])->not->toHaveKey('refactor-circus/pennantplus');
});

it('has no browser test tooling', function (): void {
    $composer = rosterComposer();
    $root = dirname(__DIR__, 2);

    expect((array) $composer['require-dev'])->not->toHaveKey('pestphp/pest-plugin-browser')
        ->and((array) $composer['scripts'])->not->toHaveKey('test:browser')
        ->and((string) json_encode($composer['scripts']))->not->toContain('--exclude-testsuite=Browser')
        ->and((string) file_get_contents($root.'/phpunit.xml.dist'))->not->toContain('tests/Browser')
        ->and(is_file($root.'/package.json'))->toBeFalse()
        ->and(is_file($root.'/package-lock.json'))->toBeFalse()
        ->and(is_file($root.'/.github/workflows/browser-tests.yml'))->toBeFalse()
        ->and((string) file_get_contents($root.'/ring-master.yml'))->not->toContain('browser_test');
});
