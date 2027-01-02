<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\FileViewFinder;
use RefactorCircus\Keystone\Testing\Arch;
use RefactorCircus\Roster\Domains\Organization\Enums\MembershipSource;
use RefactorCircus\Roster\Support\Tables;
use RefactorCircus\Roster\Tests\TestCase;

const ROSTER_DOMAINS = __DIR__.'/../src/Domains';

const ROSTER_ACTIONS = [ROSTER_DOMAINS.'/*/Actions/*.php', __DIR__.'/../src/Transfers/Flows/Actions/*.php'];

/**
 * Roster's core: the classes that must name neither the SSO nor the SCIM
 * domain. Both now live in refactor-circus/guardian, which reaches Roster
 * only through the registration seams.
 */
const ROSTER_CORE = [
    'RefactorCircus\Roster\Support\Authorization\Authorizer' => 'src/Support/Authorization/Authorizer.php',
    'RefactorCircus\Roster\Roster' => 'src/Roster.php',
    'RefactorCircus\Roster\Domains\Organization\Concerns\ManagesMemberships' => 'src/Domains/Organization/Concerns/ManagesMemberships.php',
    'RefactorCircus\Roster\Domains\Organization\Resources\MemberResource' => 'src/Domains/Organization/Resources/MemberResource.php',
    'RefactorCircus\Roster\Support\Audit' => 'src/Support/Audit.php',
    'RefactorCircus\Roster\Domains\Organization\Enums\MembershipSource' => 'src/Domains/Organization/Enums/MembershipSource.php',
];

/**
 * The SSO and SCIM names core must not spell out: their permission prefixes
 * and the SCIM membership source, as quoted literals.
 */
const SSO_SCIM_PATTERNS = ['/\broster\.sso\b/', '/\broster\.scim\b/', "/'scim'/", '/"scim"/'];

/**
 * Every line of these files (relative to the package root) that matches a
 * pattern, as `file:line: text`.
 *
 * @param  array<int, string>  $files
 * @param  array<int, string>  $patterns
 * @return array<int, string>
 */
function linesMatching(array $files, array $patterns): array
{
    $hits = [];

    foreach ($files as $file) {
        foreach (file(__DIR__.'/../'.$file) ?: [] as $number => $line) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    $hits[] = $file.':'.($number + 1).': '.trim($line);

                    break;
                }
            }
        }
    }

    return $hits;
}

/**
 * The `policies` array of `config/roster.php`, as written in the file.
 */
function policiesSource(): string
{
    $config = (string) file_get_contents(__DIR__.'/../config/roster.php');

    return preg_match("/'policies'\s*=>\s*\[(.*?)\n    \],/s", $config, $match) === 1 ? $match[1] : '';
}

/**
 * The policies registered with the Gate once Roster has booted, including
 * any a domain or package resource registers itself, outside
 * `roster.policies`. Boots the test application and tears it down again.
 *
 * @return array<class-string, class-string>
 */
function bootedGatePolicies(): array
{
    $case = new class('bootedGatePolicies') extends TestCase
    {
        /**
         * @return array<class-string, class-string>
         */
        public function gatePolicies(): array
        {
            $this->setUp();

            try {
                return Gate::policies();
            } finally {
                $this->tearDown();
            }
        }
    };

    return $case->gatePolicies();
}

arch()->preset()->php();

arch()->preset()->security();

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('RefactorCircus\Roster')
    ->toUseStrictTypes();

arch('actions are final classes')
    ->expect(Arch::domainNamespaces('RefactorCircus\Roster', ROSTER_DOMAINS, 'Actions'))
    ->classes()
    ->toBeFinal();

arch('actions take their input as Data objects, not arrays')
    ->expect(fn (): array => array_values(array_filter(
        array_map(function (string $action): ?string {
            foreach ((new ReflectionMethod($action, 'execute'))->getParameters() as $parameter) {
                $type = $parameter->getType();

                if ($type instanceof ReflectionNamedType && $type->getName() === 'array' && in_array($parameter->getName(), ['data', 'filters', 'input', 'attributes', 'values'], true)) {
                    return $action.'::execute($'.$parameter->getName().')';
                }
            }

            return null;
        }, Arch::domainClasses('RefactorCircus\Roster', ROSTER_DOMAINS, 'Actions')),
    )))
    ->toBeEmpty();

arch('action input validates itself')
    ->expect(fn (): array => Arch::dataWithoutRules(Arch::domainClasses('RefactorCircus\Roster', ROSTER_DOMAINS, 'Data')))
    ->toBeEmpty();

arch('package models are final, except the extendable owned-mode user')
    ->expect(Arch::domainNamespaces('RefactorCircus\Roster', ROSTER_DOMAINS, 'Models'))
    ->classes()
    ->toBeFinal()
    ->ignoring('RefactorCircus\Roster\Domains\User\Models\UserModel');

arch('every action is reachable from the HTTP API and MCP')
    ->expect(fn (): array => parityGaps())
    ->toBeEmpty();

arch('every API and MCP request names the permission it needs')
    ->expect([
        ...Arch::domainNamespaces('RefactorCircus\Roster', ROSTER_DOMAINS, 'Http/Requests'),
        ...Arch::domainNamespaces('RefactorCircus\Roster', ROSTER_DOMAINS, 'Mcp/Requests'),
    ])
    ->classes()
    ->toHaveMethod('ability');

arch('every action dispatches a starting, a finished and a failed event')
    ->expect(fn (): array => Arch::actionEventGaps(ROSTER_ACTIONS, failed: true))
    ->toBeEmpty();

arch('actions write inside a transaction')
    ->expect(fn (): array => Arch::writesOutsideTransactions(ROSTER_ACTIONS))
    ->toBeEmpty();

arch('every model fires an event for every lifecycle hook')
    ->expect(fn (): array => Arch::modelEventGaps(Arch::domainClasses('RefactorCircus\Roster', ROSTER_DOMAINS, 'Models')))
    ->toBeEmpty();

arch('requests validate once, with the Data rules, and build from what they validated')
    ->expect(fn (): array => array_values(array_filter(
        [...(array) glob(ROSTER_DOMAINS.'/*/Http/Requests/*.php'), ...(array) glob(ROSTER_DOMAINS.'/*/Mcp/Requests/*.php')],
        fn (string $path): bool => str_contains((string) file_get_contents($path), 'Data::from('),
    )))
    ->toBeEmpty();

arch('every model has a policy in roster.policies')
    ->expect(fn (): array => Arch::modelsWithoutPolicies(
        Arch::domainClasses('RefactorCircus\Roster', ROSTER_DOMAINS, 'Models'),
        (require __DIR__.'/../config/roster.php')['policies'] + bootedGatePolicies(),
    ))
    ->toBeEmpty();

arch('tables are named through Tables, never as literals')
    ->expect(fn (): array => Arch::literalTableNames(
        [...array_values(array_filter(
            array_map(fn (SplFileInfo $file): string => $file->getPathname(), iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src', FilesystemIterator::SKIP_DOTS)))),
            fn (string $path): bool => str_ends_with($path, '.php') && ! str_ends_with(str_replace('\\', '/', $path), 'Support/Tables.php'),
        )), ...(array) glob(__DIR__.'/../database/migrations/*.php'), ...(array) glob(__DIR__.'/../database/migrations/*/*.php')],
        array_values(array_diff(Tables::DEFAULTS, ['users'])),
    ))
    ->toBeEmpty();

/**
 * Every file under these package folders (or the file itself, when one names
 * a file) whose content contains one of the strings, as "path: string".
 *
 * @param  array<int, string>  $folders
 * @param  array<int, string>  $needles
 * @param  array<int, string>  $except  Paths, relative to the package, left out.
 * @return array<int, string>
 */
function rosterFilesContaining(array $folders, array $needles, array $except = []): array
{
    $found = [];

    foreach ($folders as $folder) {
        $files = is_file(__DIR__.'/../'.$folder)
            ? [new SplFileInfo(__DIR__.'/../'.$folder)]
            : new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../'.$folder, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            $path = str_replace('\\', '/', str_replace(__DIR__.'/../', '', $file->getPathname()));

            foreach ($except as $excluded) {
                if ($path === $excluded || str_starts_with($path, rtrim($excluded, '/').'/')) {
                    continue 2;
                }
            }

            $content = (string) file_get_contents($file->getPathname());

            foreach ($needles as $needle) {
                if (str_contains($content, $needle)) {
                    $found[] = $path.': '.$needle;
                }
            }
        }
    }

    return $found;
}

arch('nothing in Roster uses the removed Role domain')
    ->expect('RefactorCircus\Roster\Domains\Role')
    ->not->toBeUsedIn('RefactorCircus\Roster');

arch('nothing in Roster uses the removed Permission domain')
    ->expect('RefactorCircus\Roster\Domains\Permission')
    ->not->toBeUsedIn('RefactorCircus\Roster');

// Catches what `toBeUsedIn` cannot: class names in config, migrations,
// strings and docblocks.
arch('no source, config, migration or workbench file names the Role or Permission domain')
    ->expect(fn (): array => rosterFilesContaining(
        ['src', 'config', 'database', 'workbench/app', 'workbench/database'],
        ['Domains\\Role\\', 'Domains\\Permission\\', 'Domains/Role/', 'Domains/Permission/'],
    ))
    ->toBeEmpty();

/**
 * Every line, under these folders (relative to the package, or to `$root`),
 * that names Guardian in any case, as `path:line`.
 *
 * @param  array<int, string>  $paths
 * @return array<int, string>
 */
function rosterGuardianMentions(array $paths, string $root = __DIR__.'/..'): array
{
    $found = [];
    $root = rtrim($root, '/').'/';

    foreach ($paths as $path) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$path, FilesystemIterator::SKIP_DOTS)) as $file) {
            /** @var SplFileInfo $file */
            foreach (file($file->getPathname()) ?: [] as $number => $line) {
                if (stripos($line, 'guardian') !== false) {
                    $found[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root))).':'.($number + 1);
                }
            }
        }
    }

    return $found;
}

// Roster requires only Keystone: a role store plugs into Keystone's
// authorization contract without Roster naming it.
arch('nothing Roster ships names Guardian')
    ->expect(fn (): array => rosterGuardianMentions(['src', 'config', 'database']))
    ->toBeEmpty();

it('catches Guardian named in any case', function (): void {
    $root = sys_get_temp_dir().'/roster-guardian-guard-'.getmypid();

    if (! is_dir($root.'/src')) {
        mkdir($root.'/src', 0777, true);
    }

    file_put_contents($root.'/src/Clean.php', "<?php\n// nothing here\n");
    file_put_contents($root.'/src/Named.php', "<?php\n// install GUARDIAN\nuse RefactorCircus\\Guardian\\Roles;\n");

    expect(rosterGuardianMentions(['src'], $root))->toEqualCanonicalizing(['src/Named.php:2', 'src/Named.php:3']);
});

arch('Roster uses nothing from Cortex: Cortex registers its own screens')
    ->expect('RefactorCircus\Cortex')
    ->not->toBeUsedIn('RefactorCircus\Roster');

/**
 * What Keystone 3 removed or moved to Keen and Cortex, and Roster's own
 * history tool, which Keen's replaced. This file names them to look for them;
 * the CHANGELOG and UPGRADE.md, which describe the move, are not searched.
 */
const KEYSTONE_2_NAMES = [
    'RefactorCircus\Keystone\Audit\\',
    'RefactorCircus\Keystone\Cortex\\',
    'RefactorCircus\Keystone\Contracts\UnauditedActionEvent',
    'RefactorCircus\Keystone\Mcp\Tools\ListHistoryTool',
    'RefactorCircus\Keystone\Http\Controllers\HistoryController',
    'ListRosterHistoryTool',
    'CortexIntegration',
    'withoutHistory',
    'loadHistoryRoutes',
    'registerCortex',
    '->audits()',
];

arch('nothing Roster ships names what Keystone 3 removed')
    ->expect(fn (): array => rosterFilesContaining(['src', 'config'], KEYSTONE_2_NAMES))
    ->toBeEmpty();

/**
 * A `class_exists(` call that names Impex on the same line: the guard Roster
 * 2.x kept around its optional Impex integration (D-001 requires it now).
 */
const IMPEX_CLASS_EXISTS = '/class_exists\([^;]*Impex/';

/**
 * Every PHP file under src/, relative to the package root.
 *
 * @return array<int, string>
 */
function rosterSourceFiles(): array
{
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src', FilesystemIterator::SKIP_DOTS)) as $file) {
        /** @var SplFileInfo $file */
        if ($file->getExtension() === 'php') {
            $files[] = 'src/'.str_replace('\\', '/', substr($file->getPathname(), strlen(__DIR__.'/../src/')));
        }
    }

    sort($files);

    return $files;
}

// Roster requires Impex: CSV transfers are switched off with
// `roster.transfers.enabled`, never by checking whether Impex is installed.
arch('nothing in src/ guards Impex with class_exists()')
    ->expect(fn (): array => linesMatching(rosterSourceFiles(), [IMPEX_CLASS_EXISTS]))
    ->toBeEmpty();

it('catches each class_exists() guard on Impex it looks for', function (string $line, bool $caught): void {
    expect(preg_match(IMPEX_CLASS_EXISTS, $line) === 1)->toBe($caught);
})->with([
    'imported class' => ['return class_exists(Impex::class);', true],
    'qualified class' => ['if (class_exists(\RefactorCircus\Impex\Impex::class)) {', true],
    'string name' => ["class_exists('RefactorCircus\\\\Impex\\\\ImpexServiceProvider')", true],
    'another package' => ['class_exists(Cortex::class)', false],
    'the switch' => ["\$package->flag('transfers.enabled', true)", false],
]);

arch('Roster ships no redirect-domains UI')
    ->expect(fn (): array => rosterFilesContaining(['src', 'resources'], ['redirect-domains', 'RedirectDomain']))
    ->toBeEmpty();

arch('Roster ships no audit trail or history navigation')
    ->expect(fn (): array => rosterFilesContaining(['src', 'resources'], ['historyNavItem', 'audit-trail']))
    ->toBeEmpty();

/**
 * Every line, under these folders or files (relative to the package, or to
 * `$root`), that names Atrium in any case, as `path:line`. Generated
 * workbench state (storage, caches) is skipped.
 *
 * @param  array<int, string>  $paths
 * @return array<int, string>
 */
function rosterAtriumMentions(array $paths, string $root = __DIR__.'/..'): array
{
    $found = [];
    $root = rtrim($root, '/').'/';

    foreach ($paths as $path) {
        $absolute = $root.$path;

        if (! file_exists($absolute)) {
            continue;
        }

        $files = is_file($absolute)
            ? [new SplFileInfo($absolute)]
            : new RecursiveIteratorIterator(new RecursiveDirectoryIterator($absolute, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));

            if (str_starts_with($relative, 'workbench/storage/') || str_starts_with($relative, 'workbench/bootstrap/cache/')) {
                continue;
            }

            foreach (file($file->getPathname()) ?: [] as $number => $line) {
                if (stripos($line, 'atrium') !== false) {
                    $found[] = $relative.':'.($number + 1);
                }
            }
        }
    }

    return $found;
}

/**
 * Every `composer.json` key that names Atrium, as `section.key`: any
 * dependency (`refactor-circus/atrium` or any key containing `atrium`), and
 * any `extra` key but `atrium`, the front-end module's declaration (a plain
 * JSON block Atrium reads, not a dependency on it).
 *
 * @return array<int, string>
 */
function rosterComposerAtriumKeys(): array
{
    /** @var array<string, mixed> $composer */
    $composer = json_decode((string) file_get_contents(__DIR__.'/../composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $found = [];

    foreach (['require', 'require-dev', 'suggest', 'conflict', 'extra'] as $section) {
        foreach (array_keys((array) ($composer[$section] ?? [])) as $key) {
            if (stripos((string) $key, 'atrium') !== false && ! ($section === 'extra' && $key === 'atrium')) {
                $found[] = $section.'.'.$key;
            }
        }
    }

    return $found;
}

// Roster's PHP never names Atrium. Its Atrium front-end module (JS only) lives
// in `atrium/` (sources) and `dist/atrium/` (the build), outside these paths.
arch('nothing Roster ships names Atrium')
    ->expect(fn (): array => rosterAtriumMentions(['src', 'config', 'database', 'lang', 'resources/views', 'workbench', 'testbench.yaml']))
    ->toBeEmpty();

arch('composer.json neither requires, suggests nor conflicts with Atrium, and declares only the module')
    ->expect(fn (): array => rosterComposerAtriumKeys())
    ->toBeEmpty();

arch('Roster has no Atrium folder')
    ->expect(fn (): bool => is_dir(__DIR__.'/../src/Atrium'))
    ->toBeFalse();

arch('Roster uses no Atrium class')
    ->expect('RefactorCircus\Atrium')
    ->not->toBeUsedIn('RefactorCircus\Roster');

/**
 * Whether a `roster::` view exists in the package's own views, as
 * `view()->exists()` answers for it without an application.
 */
function rosterViewExists(string $name): bool
{
    $finder = new FileViewFinder(new Filesystem, []);
    $finder->addNamespace('roster', __DIR__.'/../resources/views');

    try {
        $finder->find($name);

        return true;
    } catch (InvalidArgumentException) {
        return false;
    }
}

arch('Roster\'s old tab registry is gone')
    ->expect(fn (): array => array_values(array_filter([
        ...array_map(
            fn (string $class): ?string => class_exists($class) ? $class : null,
            ['RefactorCircus\\Roster\\Atrium\\Tabs', 'RefactorCircus\\Roster\\Atrium\\TabDefinition', 'RefactorCircus\\Roster\\Atrium\\TabVisibility'],
        ),
        ...array_map(
            fn (string $view): ?string => rosterViewExists($view) ? $view : null,
            ['roster::ui.partials.tabs', 'roster::ui.partials.registered-tab'],
        ),
    ])))
    ->toBeEmpty();

/**
 * Every file under resources/views, relative to it.
 *
 * @return array<int, string>
 */
function rosterViewFiles(): array
{
    $root = __DIR__.'/../resources/views/';
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        /** @var SplFileInfo $file */
        $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
    }

    sort($files);

    return $files;
}

it('ships exactly the three plain views', function (): void {
    expect(rosterViewFiles())->toBe([
        'impersonation-banner.blade.php',
        'invitations/show.blade.php',
        'partials/impersonation-banner-plain.blade.php',
    ])
        ->and(is_dir(__DIR__.'/../resources/views/ui'))->toBeFalse();
});

it('catches Atrium named in any case, in folders and single files', function (): void {
    $root = sys_get_temp_dir().'/roster-atrium-guard-'.getmypid();

    if (! is_dir($root.'/src')) {
        mkdir($root.'/src', 0777, true);
    }

    file_put_contents($root.'/src/Clean.php', "<?php\n// nothing here\n");
    file_put_contents($root.'/src/Named.php', "<?php\n// the ATRIUM dashboard\nuse RefactorCircus\\Atrium\\Atrium;\n");
    file_put_contents($root.'/testbench.yaml', "providers:\n  - atrium\n");

    expect(rosterAtriumMentions(['src', 'testbench.yaml', 'missing'], $root))
        ->toEqualCanonicalizing(['src/Named.php:2', 'src/Named.php:3', 'testbench.yaml:2']);
});

// This file names them to check they are gone. The CHANGELOG, which tells
// upgraders what was removed, is not searched.
arch('nothing names Roster\'s old tab registry')
    ->expect(fn (): array => rosterFilesContaining(
        ['src', 'resources', 'tests', 'README.md'],
        ['Atrium\\Tabs', 'Roster\\Atrium\\TabDefinition', 'TabVisibility', 'partials.tabs', 'registered-tab'],
        ['tests/ArchTest.php'],
    ))
    ->toBeEmpty();

it('names core classes that exist', function (string $class): void {
    expect(class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class))->toBeTrue("{$class} does not exist")
        ->and(is_file(__DIR__.'/../'.ROSTER_CORE[$class]))->toBeTrue();
})->with(array_keys(ROSTER_CORE));

// One rule per class: with several targets, `not->toUse()` fails only when
// every one of them uses the namespace. Pest matches a target by name
// prefix, so `RefactorCircus\Roster\Roster` would also take in
// RosterServiceProvider, which is not one of the listed classes.
foreach (array_keys(ROSTER_CORE) as $class) {
    arch("{$class} uses no class of the SSO or SCIM domain")
        ->expect($class)
        ->not->toUse(['RefactorCircus\Roster\Domains\Sso', 'RefactorCircus\Roster\Domains\Scim'])
        ->ignoring('RefactorCircus\Roster\RosterServiceProvider');
}

it('has no MembershipSource::Scim, and nothing uses it', function (): void {
    $files = array_filter(
        [__DIR__.'/../src', __DIR__.'/../database', __DIR__.'/../resources', __DIR__.'/../config', __DIR__.'/../workbench'],
        is_dir(...),
    );

    $uses = [];

    foreach ($files as $directory) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            /** @var SplFileInfo $file */
            if ($file->getExtension() === 'php' && preg_match('/MembershipSource::Scim\b/', (string) file_get_contents($file->getPathname())) === 1) {
                $uses[] = $file->getPathname();
            }
        }
    }

    expect(defined(MembershipSource::class.'::Scim'))->toBeFalse()
        ->and(MembershipSource::tryFrom('scim'))->toBeNull()
        ->and($uses)->toBe([]);
});

it('spells out no SSO or SCIM name in core', function (): void {
    expect(linesMatching([...array_values(ROSTER_CORE), 'src/Support/Authorization/Resources.php'], SSO_SCIM_PATTERNS))->toBe([]);
});

it('catches each SSO and SCIM name it looks for', function (string $line, bool $caught): void {
    $matches = array_filter(SSO_SCIM_PATTERNS, fn (string $pattern): bool => preg_match($pattern, $line) === 1);

    expect($matches !== [])->toBe($caught);
})->with([
    'sso permission' => ["'roster.sso.view' => 'View SSO.',", true],
    'scim prefix' => ['$resources->rosterResource(\'roster.scim\', $model);', true],
    'single-quoted source' => ["\$this->join(\$organization, \$user, 'scim');", true],
    'double-quoted source' => ['$source === "scim"', true],
    'a longer prefix' => ["'roster.ssohelp.view'", false],
    'a longer source' => ["'scimitar'", false],
    'a class name' => ['ScimTokenModel::class', false],
]);

it('lists no SSO or SCIM model in the config policies', function (): void {
    $policies = policiesSource();

    expect($policies)->toContain('UserModel::class')
        ->and(preg_match_all('/\b(sso|scim)/i', $policies))->toBe(0)
        ->and(array_values(array_filter(
            array_keys((require __DIR__.'/../config/roster.php')['policies']),
            fn (string $model): bool => preg_match('/\\\\(Sso|Scim)\\\\/', $model) === 1,
        )))->toBe([]);
});
