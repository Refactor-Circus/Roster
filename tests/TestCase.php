<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Foundation\Testing\DatabaseTransactionsManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use LogicException;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Impex\ImpexServiceProvider;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Authorization\Contracts\Roles;
use RefactorCircus\Keystone\Authorization\GatePermissions;
use RefactorCircus\Keystone\Authorization\NullRoles;
use RefactorCircus\Roster\RosterServiceProvider;
use RefactorCircus\Roster\Support\Authorization\ImpersonationAwarePermissions;
use ReflectionProperty;
use RuntimeException;
use Workbench\App\Models\User;

use function Orchestra\Testbench\default_migration_path;

abstract class TestCase extends Orchestra
{
    /**
     * The test-case classes whose database this process has migrated.
     *
     * @var array<string, true>
     */
    private static array $migrated = [];

    /**
     * The RSA key pair Passport signs and checks access tokens with, made
     * once per process (`passport:keys` writes one to storage/).
     *
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    /**
     * Roster runs on Keystone's defaults unless a test binds a role store
     * (`withRoleStore()`, tests/Authorization): nothing in Roster or its
     * workbench may bind `Permissions` or `Roles` itself.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // No test reaches the network: an HTTP call without a fake fails.
        Http::preventStrayRequests();

        $permissions = $this->app->make(Permissions::class);
        $bound = $permissions instanceof ImpersonationAwarePermissions
            ? (new ReflectionProperty($permissions, 'permissions'))->getValue($permissions)
            : $permissions;

        if (! $bound instanceof GatePermissions || ! $this->app->make(Roles::class) instanceof NullRoles) {
            throw new LogicException('Roster tests start on Keystone\'s GatePermissions and NullRoles; got '.get_debug_type($bound).' and '.get_debug_type($this->app->make(Roles::class)).'.');
        }
    }

    /**
     * Roster's required suite packages boot as a host auto-discovers them:
     * Impex, then Keen, then Roster.
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PassportServiceProvider::class,
            McpServiceProvider::class,
            ImpexServiceProvider::class,
            KeenServiceProvider::class,
            RosterServiceProvider::class,
        ];
    }

    /**
     * Sign the user in as a host's browser is: to the session and to the
     * API's `api` guard (`auth:api`, Passport, the default
     * `roster.routes.middleware` and `roster.mcp.web.middleware`). A named
     * guard signs in to that guard alone.
     *
     * @param  string|null  $guard
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        parent::be($user, $guard);

        if ($guard === null) {
            $this->app?->make(AuthFactory::class)->guard('api')->setUser($user);
        }

        return $this;
    }

    protected function defineEnvironment($app): void
    {
        // Passport's install: the API's `auth:api` guard on the `passport`
        // driver, and the keys `passport:keys` would write.
        $keys = self::passportKeys();

        $app['config']->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);
        $app['config']->set('passport.private_key', $keys['private']);
        $app['config']->set('passport.public_key', $keys['public']);

        // Impex's and Cortex's own dashboard registration is no part of
        // Roster, so it stays off here.
        $app['config']->set('impex.ui.enabled', false);
        $app['config']->set('cortex.ui.enabled', false);
        // Keen is always booted, as in every host, but Roster's entries and
        // their queries stay out of the way: tests/Modes/Keen (KeenTestCase)
        // turns Roster's auditing back on, and a test that needs it sets it.
        $app['config']->set('roster.audit.enabled', false);

        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('cache.default', 'array');
        // Minimum bcrypt cost: hashing is the slowest part of creating users,
        // and the workbench's .env (BCRYPT_ROUNDS=12) would otherwise leak in.
        $app['config']->set('hashing.bcrypt.rounds', 4);
        $app['config']->set('roster.users.model', User::class);
        // Surface tests cover behaviour; tests/Authorization turns it back on.
        $app['config']->set('roster.authorization.enabled', false);
        // The same for authentication: surface tests call the API as guests,
        // without the default `auth:api`, which tests/Authorization keeps.
        $app['config']->set('roster.routes.middleware', ['api', 'throttle:roster']);
        // Impex runs drive inline on the sync queue, so a CSV import or
        // export completes (or parks on its confirmation) within the call.
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('filesystems.disks.local.root', sys_get_temp_dir().'/roster-tests-'.getmypid());

        $file = $this->databaseFile();

        if (! is_file($file)) {
            touch($file);
        }

        $app['config']->set('database.connections.testing.database', $file);
        // Throwaway data: skip fsyncs and keep the rollback journal in memory.
        $app['config']->set('database.connections.testing.synchronous', 'off');
        $app['config']->set('database.connections.testing.journal_mode', 'memory');
    }

    /**
     * Migrations run once per test-case class and parallel worker, into a
     * file database; each test then runs in a transaction that's rolled back.
     * Re-running 20 migrations for every test was most of the suite's time.
     */
    protected function defineDatabaseMigrations(): void
    {
        if (! isset(self::$migrated[$this->schemaKey()])) {
            Artisan::call('migrate:fresh', ['--path' => $this->migrationPaths(), '--realpath' => true]);
            $this->afterMigrating();
            self::$migrated[$this->schemaKey()] = true;
        }

        $this->beginTestTransaction();
    }

    /**
     * @return array<int, string>
     */
    protected function migrationPaths(): array
    {
        return [
            default_migration_path(),
            dirname(__DIR__).'/workbench/database/migrations',
            dirname(__DIR__).'/database/migrations',
            // Impex's migrations are publish-only.
            dirname(__DIR__).'/vendor/refactor-circus/impex/database/migrations',
            // Keen's audit tables: Keen is booted in every test.
            dirname(__DIR__).'/vendor/refactor-circus/keen/database/migrations',
        ];
    }

    /**
     * Schema a test case adds beyond the migrations (e.g. a custom users table).
     */
    protected function afterMigrating(): void {}

    /**
     * The same as Laravel's DatabaseTransactions, so after-commit callbacks
     * still fire when the test's own transaction level is reached.
     */
    private function beginTestTransaction(): void
    {
        $database = $this->app->make('db');
        $connection = $database->connection();
        $this->app->instance('db.transactions', $manager = new DatabaseTransactionsManager([$connection->getName()]));
        $connection->setTransactionManager($manager);
        $connection->beginTransaction();

        $this->beforeApplicationDestroyed(fn () => $connection->rollBack());
    }

    /**
     * One schema per test-case class (modes differ), per parallel worker.
     */
    private function schemaKey(): string
    {
        return get_parent_class($this) ?: static::class;
    }

    private function databaseFile(): string
    {
        return sys_get_temp_dir().'/roster-tests-'.md5($this->schemaKey()).'-'.(getenv('TEST_TOKEN') ?: '0').'.sqlite';
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function passportKeys(): array
    {
        if (self::$passportKeys !== null) {
            return self::$passportKeys;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make an RSA key pair for Passport: '.openssl_error_string());
        }

        return self::$passportKeys = ['private' => $private, 'public' => $details['key']];
    }
}
