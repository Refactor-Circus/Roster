<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Tests;

/**
 * Roster recording to refactor-circus/keen's suite-wide audit log. Keen is
 * booted in every test (TestCase); this mode turns `roster.audit.enabled`
 * back on, so Roster's hooks are registered and its changes recorded.
 */
abstract class KeenTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('roster.audit.enabled', true);
    }
}
