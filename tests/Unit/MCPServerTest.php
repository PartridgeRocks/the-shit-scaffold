<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TheShit\Scaffold\MCP\ScaffoldServer;

class MCPServerTest extends TestCase
{
    private ScaffoldServer $server;

    protected function setUp(): void
    {
        $this->server = new ScaffoldServer();
    }

    public function test_server_registers_three_tools()
    {
        $tools = $this->server->getTools();
        $this->assertCount(3, $tools);
    }

    public function test_server_has_generate_tool()
    {
        $tools = $this->server->getTools();
        $toolNames = array_map(fn ($t) => $t['name'], $tools);
        $this->assertContains('generate', $toolNames);
    }

    public function test_server_has_validate_tool()
    {
        $tools = $this->server->getTools();
        $toolNames = array_map(fn ($t) => $t['name'], $tools);
        $this->assertContains('validate', $toolNames);
    }

    public function test_server_has_list_generators_tool()
    {
        $tools = $this->server->getTools();
        $toolNames = array_map(fn ($t) => $t['name'], $tools);
        $this->assertContains('list_generators', $toolNames);
    }

    public function test_validate_tool_accepts_json_string()
    {
        $config = json_encode([
            'models' => [
                'Post' => [
                    'columns' => [
                        'title' => 'string',
                    ],
                ],
            ],
        ]);

        $result = $this->server->executeTool('validate', [
            'config' => $config,
        ]);

        $this->assertTrue($result['valid']);
    }

    public function test_validate_tool_rejects_invalid_config()
    {
        $config = json_encode([
            'models' => [
                'post' => [  // invalid: not PascalCase
                    'columns' => [
                        'title' => 'string',
                    ],
                ],
            ],
        ]);

        $result = $this->server->executeTool('validate', [
            'config' => $config,
        ]);

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_list_generators_returns_blueprint()
    {
        $result = $this->server->executeTool('list_generators', []);

        $this->assertArrayHasKey('generators', $result);
        $this->assertNotEmpty($result['generators']);
        $this->assertEquals('blueprint', $result['generators'][0]['name']);
    }

    public function test_list_generators_includes_supported_types()
    {
        $result = $this->server->executeTool('list_generators', []);

        $this->assertArrayHasKey('supported_column_types', $result);
        $this->assertArrayHasKey('text', $result['supported_column_types']);
        $this->assertArrayHasKey('numeric', $result['supported_column_types']);
    }

    public function test_list_generators_includes_relationships()
    {
        $result = $this->server->executeTool('list_generators', []);

        $this->assertArrayHasKey('supported_relationships', $result);
        $this->assertContains('belongsTo', $result['supported_relationships']);
        $this->assertContains('hasMany', $result['supported_relationships']);
    }

    public function test_validate_rejects_missing_config()
    {
        $result = $this->server->executeTool('validate', []);

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_generate_rejects_missing_config()
    {
        $result = $this->server->executeTool('generate', []);

        $this->assertEquals('error', $result['status']);
        $this->assertStringContainsString('Missing', $result['message']);
    }

    public function test_execute_tool_handles_unknown_tool()
    {
        $result = $this->server->executeTool('unknown_tool', []);

        $this->assertEquals('error', $result['status']);
        $this->assertStringContainsString('Unknown tool', $result['message']);
    }
}
