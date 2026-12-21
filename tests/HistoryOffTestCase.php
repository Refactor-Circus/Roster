<?php

declare(strict_types=1);

namespace RefactorCircus\Roster\Tests;

/**
 * Roster auditing, with both of its Keen history flags off before it boots,
 * as a host that keeps Roster's history to itself configures it.
 */
abstract class HistoryOffTestCase extends KeenTestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('roster.keen.history.routes', false);
        $app['config']->set('roster.keen.history.mcp', false);
    }
}
