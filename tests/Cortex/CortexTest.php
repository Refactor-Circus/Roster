<?php

declare(strict_types=1);

use Laravel\Ai\Contracts\Tool as AgentTool;
use Laravel\Ai\Tools\Request;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Cortex\Domains\ConcreteServer\Actions\CreateMcpInstructionVersionAction;
use RefactorCircus\Cortex\Domains\ConcreteServer\Data\CreateMcpInstructionVersionData;
use RefactorCircus\Cortex\Domains\ConcreteServer\Services\McpServerRegistry;
use RefactorCircus\Cortex\Domains\Tool\Actions\CreateToolDescriptionVersionAction;
use RefactorCircus\Cortex\Domains\Tool\Data\CreateToolDescriptionVersionData;
use RefactorCircus\Cortex\Domains\Tool\Services\ToolRegistry;
use RefactorCircus\Cortex\Facades\Cortex;
use RefactorCircus\Roster\Domains\User\Mcp\Tools\ListUsersTool;
use RefactorCircus\Roster\Mcp\RosterServer;

/*
 * Cortex 4 picks Roster up on its own from Keystone's package registry:
 * Roster calls nothing of Cortex's, and `roster.cortex.*` decides what is
 * offered. Cortex 4 reads the tools RosterServer::createContext() serves, so
 * the `list-roster-history-tool` Roster adds while it audits and
 * `roster.keen.history.mcp` is on reaches agents with the rest.
 * Cortex registers every Roster tool as `roster__{tool}` (Cortex D-014);
 * `roster.cortex.tools` and description overrides keep the bare names.
 */

it('registers the MCP server with Cortex', function (): void {
    $servers = app(McpServerRegistry::class);

    expect($servers->has('roster'))->toBeTrue()
        ->and($servers->get('roster'))->toBe(RosterServer::class)
        ->and($servers->defaultInstructions('roster'))->toStartWith("Manage this application's users");
});

it('offers every Roster tool to Cortex agents as roster__{tool}, tagged roster', function (): void {
    $tools = app(ToolRegistry::class);

    $names = array_map(fn (string $class): string => 'roster__'.app($class)->name(), RosterServer::TOOLS);

    expect($names)->not->toBeEmpty()
        ->and(array_diff($names, $tools->names()))->toBe([])
        ->and($tools->get('roster__list-users-tool'))->toBeInstanceOf(AgentTool::class);

    foreach ($names as $name) {
        expect($tools->tagsFor($name))->toContain('roster');
    }
});

it('offers agents the history tool Roster adds to its server while it audits, and not once roster.keen.history.mcp is off', function (): void {
    config()->set('roster.audit.enabled', true);
    app()->forgetInstance(ToolRegistry::class);

    expect(app(ToolRegistry::class)->names())->toContain('roster__list-roster-history-tool');

    config()->set('roster.keen.history.mcp', false);
    app()->forgetInstance(ToolRegistry::class);

    expect(app(ToolRegistry::class)->names())->not->toContain('roster__list-roster-history-tool');
});

it('offers only the tools listed in config', function (): void {
    config()->set('roster.cortex.tools', ['list-users-tool', 'show-user-tool']);
    app()->forgetInstance(ToolRegistry::class);

    $tools = app(ToolRegistry::class);

    expect($tools->has('roster__list-users-tool'))->toBeTrue()
        ->and($tools->has('roster__show-user-tool'))->toBeTrue()
        ->and($tools->has('roster__delete-user-tool'))->toBeFalse();
});

it('serves the instructions published in Cortex', function (): void {
    app(CreateMcpInstructionVersionAction::class)->execute('roster', new CreateMcpInstructionVersionData(content: 'Never delete users.', publish: true));

    expect((new RosterServer(new FakeTransporter))->createContext()->instructions)->toBe('Never delete users.');
});

it('serves tool descriptions published in Cortex, to MCP clients and agents alike', function (): void {
    app(CreateToolDescriptionVersionAction::class)->execute('list-users-tool', new CreateToolDescriptionVersionData(content: 'List our staff.', publish: true));

    expect(app(ListUsersTool::class)->description())->toBe('List our staff.')
        ->and(app(ToolRegistry::class)->get('roster__list-users-tool')->description())->toBe('List our staff.');
});

it('lets an agent call a tool as the signed-in user, with Roster permissions applied', function (): void {
    withRoleStore();
    $ada = user(['name' => 'Ada']);
    $tool = app(ToolRegistry::class)->get('roster__list-users-tool');

    // No one signed in: refused.
    expect((string) $tool->handle(new Request([])))->toContain('Unauthorized.');

    $this->actingAs($ada);

    expect((string) $tool->handle(new Request([])))->toContain('Unauthorized.');

    grant($ada, 'super-admin');

    expect((string) $tool->handle(new Request([])))->toContain('Ada');
});

it('stays out of Cortex when turned off', function (): void {
    app(CreateMcpInstructionVersionAction::class)->execute('roster', new CreateMcpInstructionVersionData(content: 'Never delete users.', publish: true));
    app(CreateToolDescriptionVersionAction::class)->execute('list-users-tool', new CreateToolDescriptionVersionData(content: 'List our staff.', publish: true));
    config()->set('roster.audit.enabled', true);

    $integration = Cortex::packages()->for('roster');

    expect($integration->active())->toBeTrue();

    config()->set('roster.cortex.enabled', false);
    app()->forgetInstance(ToolRegistry::class);
    app()->forgetInstance(McpServerRegistry::class);

    $tools = app(ToolRegistry::class)->names();
    $names = array_map(fn (string $class): string => 'roster__'.app($class)->name(), RosterServer::TOOLS);

    expect($integration->active())->toBeFalse()
        ->and($integration->tools())->toBe([])
        ->and($integration->instructions())->toBeNull()
        ->and($integration->description('list-users-tool'))->toBeNull()
        ->and(array_intersect($names, $tools))->toBe([])
        ->and($tools)->not->toContain('roster__list-roster-history-tool')
        ->and(app(McpServerRegistry::class)->has('roster'))->toBeFalse()
        ->and((new RosterServer(new FakeTransporter))->createContext()->instructions)->toStartWith("Manage this application's users")
        ->and(app(ListUsersTool::class)->description())->not->toBe('List our staff.');
});
