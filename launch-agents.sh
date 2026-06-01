#!/bin/bash

# Launch 4-agent team for the-shit/scaffold build
# Each agent gets direct task assignment

PROJECT_PATH="/Users/jordanpartridge/Sites/the-shit-scaffold"
cd "$PROJECT_PATH" || exit 1

echo "🚀 Launching the-shit/scaffold build team..."
echo ""

# Agent 71: Package Structure & Setup
echo "👨‍💼 Agent 71: Package Structure & Setup"
opencode spawn \
  --name="agent-71-scaffold-setup" \
  --task="Build composer.json, PSR-4 structure, test framework" \
  --working-dir="$PROJECT_PATH" \
  --instructions="MISSION: Get package buildable. See AGENTS.md Task 56.
- Create composer.json (Laravel 13, PHP 8.4+, Blueprint, Pest)
- Create src/TheShit/Scaffold/ structure
- Create tests/, stubs/, bin/ directories
- Ensure 'composer install' works
- PSR-4 autoloading must work
Done when: composer install succeeds, ./vendor/bin/pest runs" &

sleep 2

# Agent 72: Blueprint Integration
echo "👨‍💼 Agent 72: Blueprint Integration Layer"
opencode spawn \
  --name="agent-72-blueprint" \
  --task="Wire up Blueprint code generation engine" \
  --working-dir="$PROJECT_PATH" \
  --instructions="MISSION: Connect Blueprint. See AGENTS.md Task 57.
- Create src/TheShit/Scaffold/Config/ScaffoldConfig.php
- Create src/TheShit/Scaffold/Generators/BlueprintGenerator.php
- Implement: config validation, YAML generation, Blueprint invocation
- Write tests: tests/Unit/ScaffoldConfigTest.php, BlueprintGeneratorTest.php
Done when: Tests pass, config→blueprint pipeline works" &

sleep 2

# Agent 73: CLI Commands
echo "👨‍💼 Agent 73: CLI Commands (generate, validate, watch)"
opencode spawn \
  --name="agent-73-cli" \
  --task="Implement CLI interface" \
  --working-dir="$PROJECT_PATH" \
  --instructions="MISSION: Build CLI tools. See AGENTS.md Task 58.
- Create src/TheShit/Scaffold/Commands/GenerateCommand.php
- Create src/TheShit/Scaffold/Commands/ValidateCommand.php
- Create src/TheShit/Scaffold/Commands/WatchCommand.php
- Commands: scaffold generate, scaffold validate, scaffold watch
- Tests: tests/Feature/GenerateCommandTest.php (and others)
Done when: All commands work, tests pass, output is clean" &

sleep 2

# Agent 74: MCP Server
echo "👨‍💼 Agent 74: MCP Server Implementation"
opencode spawn \
  --name="agent-74-mcp" \
  --task="Implement MCP server for agents" \
  --working-dir="$PROJECT_PATH" \
  --instructions="MISSION: Connect to agent ecosystem. See AGENTS.md Task 59.
- Create src/TheShit/Scaffold/MCP/ScaffoldServer.php
- Implement 3 MCP tools: generate(), validate(), list_generators()
- Create bin/scaffold-mcp entrypoint
- MCP protocol on stdio transport
Done when: MCP server runs, tools are accessible to Claude" &

echo ""
echo "✅ Agent team spawned!"
echo "📊 Monitor progress:"
echo "   git log --oneline ~/Sites/the-shit-scaffold | head -20"
echo "   ps aux | grep agent-"
echo ""
echo "🔍 Every 20 minutes: system checks progress and reports"
