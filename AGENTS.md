# the-shit/scaffold - Agent Mission Briefing

## Project Overview
Build a production-grade code generation CLI + MCP server. Single source of truth: JSON config → complete Laravel scaffolds.

**Vision:** Autonomous agents feed `scaffold.json`, get models + migrations + factories + tests + resources instantly.

**Tech Stack:** Laravel 13, PHP 8.4+, Blueprint (backend), MCP (agent interface)

**Repo:** ~/Sites/the-shit-scaffold/

---

## Agent Assignments (4-Agent Team)

### Agent 71: Package Structure & Setup
**Mission:** Get the package buildable
**Task ID:** 56

**Direct Specs:**
```
~/Sites/the-shit-scaffold/
├── composer.json (Laravel 13, PHP 8.4+, Blueprint, Pest)
├── src/TheShit/Scaffold/
│   ├── Generators/
│   ├── Commands/
│   ├── MCP/
│   └── Config/
├── tests/ (Pest configuration)
├── stubs/ (Blueprint overrides)
└── LICENSE, .gitignore, README
```

**Checklist:**
- [ ] composer.json with all deps
- [ ] PSR-4 autoloading works
- [ ] `composer install` succeeds
- [ ] `./vendor/bin/pest` runs
- [ ] Directory tree matches above

**When done:** Commit to main, tag as `v0.1-structure`

---

### Agent 72: Blueprint Integration Layer
**Mission:** Wire up code generation engine
**Task ID:** 57

**Direct Specs:**

1. **ScaffoldConfig class** (`src/TheShit/Scaffold/Config/ScaffoldConfig.php`)
   - Constructor: takes JSON file path or array
   - Methods: `validate()`, `toArray()`, `getModels()`
   - Validation: required fields, column types, relationship syntax

2. **BlueprintGenerator class** (`src/TheShit/Scaffold/Generators/BlueprintGenerator.php`)
   - Constructor: takes ScaffoldConfig
   - Method: `generate(): array` returns `['models' => [...], 'migrations' => [...], ...]`
   - Internally converts our config to Blueprint YAML
   - Calls `blueprint:build` via Artisan
   - Handles errors gracefully

3. **Tests** (`tests/Unit/ScaffoldConfigTest.php`, `tests/Unit/BlueprintGeneratorTest.php`)
   - Test config parsing (valid/invalid JSON)
   - Test YAML generation
   - Test Blueprint invocation

**Example Config:**
```json
{
  "Post": {
    "columns": {
      "title": "string",
      "body": "text",
      "published": "boolean"
    },
    "relationships": {
      "belongsTo": ["User"],
      "hasMany": ["Comment"]
    }
  }
}
```

**When done:** Commit, tests pass, config-to-blueprint pipeline works

---

### Agent 73: CLI Commands
**Mission:** Make the tool usable from command line
**Task ID:** 58

**Direct Specs:**

1. **GenerateCommand** (`src/TheShit/Scaffold/Commands/GenerateCommand.php`)
   ```bash
   scaffold generate scaffold.json
   scaffold generate scaffold.json --project=/path/to/project
   ```
   - Argument: config (JSON file path)
   - Option: --project (target project path, default current)
   - Output: List generated files by type
   - Exit: 0 on success, 1 on error

2. **ValidateCommand**
   ```bash
   scaffold validate scaffold.json
   ```
   - Validates JSON syntax
   - Reports schema errors clearly
   - Exit: 0 valid, 1 invalid

3. **WatchCommand**
   ```bash
   scaffold watch scaffold.json
   ```
   - Watches config file for changes
   - Auto-runs generate on change
   - Shows timestamps and results

**Output Example:**
```
✅ Models: 3
  • Post.php
  • Comment.php
  • User.php
✅ Migrations: 3
✅ Factories: 3
✅ Tests: 3
✅ Resources: 3

Total: 15 files generated
```

**When done:** All commands work, help text clean, tests pass

---

### Agent 74: MCP Server Implementation
**Mission:** Make agents smarter
**Task ID:** 59

**Direct Specs:**

1. **MCP Server** (`src/TheShit/Scaffold/MCP/ScaffoldServer.php`)
   - Implements MCP protocol (stdio transport)
   - Exposes 3 tools to Claude:
     - `generate(config, project_path?)`
     - `validate(config)`
     - `list_generators()`
   
2. **Tool: generate()**
   ```
   Input: config (JSON string or file path), project_path (optional)
   Output: {
     status: "success|error",
     files: ["app/Models/Post.php", ...],
     message: "15 files generated"
   }
   ```

3. **Tool: validate()**
   ```
   Input: config (JSON string or file path)
   Output: {
     valid: true|false,
     errors: ["Field required: models"]
   }
   ```

4. **Binary entrypoint** (`bin/scaffold-mcp`)
   - Runnable: `./bin/scaffold-mcp`
   - Launches MCP server on stdio

**When done:** 
- MCP server runs without errors
- Test with claude-code by adding to settings
- Agents can call all 3 tools

---

## Execution Order (Dependencies)

```
Agent 71 (Package) → Done
         ↓
Agent 72 (Blueprint) → Can run in parallel with...
Agent 73 (CLI)       → but CLI depends on Blueprint classes
Agent 74 (MCP)       → depends on Blueprint

Optimal: 71 first, then 72 in parallel with research for 73/74,
         then 73 and 74 once 72 is done
```

---

## Definition of Done (per agent)

✅ **Code written** - All specs implemented
✅ **Tests pass** - `./vendor/bin/pest` or `pest tests/`
✅ **Formatted** - `./vendor/bin/pint` passes
✅ **No errors** - `php artisan tinker` can load classes
✅ **Committed** - Git commit with clear message
✅ **README updated** - Instructions for what they built

---

## File Checklist (What Should Exist)

After all agents done:
```
src/TheShit/Scaffold/
├── Config/ScaffoldConfig.php
├── Generators/
│   ├── BlueprintGenerator.php
│   └── GeneratorInterface.php
├── Commands/
│   ├── GenerateCommand.php
│   ├── ValidateCommand.php
│   └── WatchCommand.php
└── MCP/
    └── ScaffoldServer.php

tests/
├── Unit/ScaffoldConfigTest.php
├── Unit/BlueprintGeneratorTest.php
└── Feature/GenerateCommandTest.php

bin/
└── scaffold-mcp

stubs/
├── Model.stub (optional overrides)
└── Migration.stub
```

---

## Quick Start (for agents)

```bash
# Clone/navigate to project
cd ~/Sites/the-shit-scaffold

# Install deps (after Agent 71)
composer install

# Run tests
./vendor/bin/pest

# Format code
./vendor/bin/pint

# Commit
git add .
git commit -m "feat: [agent mission accomplished]"
```

---

## Communication

- All tasks tracked in Solo (jordanpartridge project, tasks 56-59)
- Check task descriptions for detailed specs
- If blocked, create new task or comment
- Final output: working `scaffold` CLI + `scaffold-mcp` server

---

**Timeline:** 1-2 hours for full team
**Next:** Deploy to Packagist, integrate with the-shit ecosystem
