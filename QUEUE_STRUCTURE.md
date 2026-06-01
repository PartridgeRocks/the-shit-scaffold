# Task Queue System - Persistent Worker Implementation

## Queue Storage

Using Solo scratchpads as task queues (reliable, observable):

```
~/Sites/.agent-tasks/
├── mechanical.queue.md     # Mechanical worker task list
├── analysis.queue.md       # Analysis worker task list
├── testing.queue.md        # Test runner task list
├── completed.log           # Completed task archive
└── agent-state.json        # Worker health snapshot
```

Each queue is a Solo scratchpad with format:
```markdown
# Mechanical Queue

## Pending
- [ ] Task 56.1: mkdir -p src/...
- [ ] Task 56.2: Create composer.json
- [ ] Task 56.3: composer install
- [ ] Task 56.4: git commit

## In Progress
- [x] (none)

## Completed
- [x] (will move here after done)
```

---

## Task Formats

### Mechanical Task (File I/O, Git)
```
Task ID: 56.1
Type: mkdir
Command: mkdir -p ~/Sites/the-shit-scaffold/src/TheShit/Scaffold/{Generators,Commands,MCP,Config}
Expected: Directory created, exit code 0
Timeout: 5s
```

### Analysis Task (Code Generation, Architecture)
```
Task ID: 57
Type: blueprint-integration
Description: Implement ScaffoldConfig and BlueprintGenerator classes
Files to create: 
  - src/TheShit/Scaffold/Config/ScaffoldConfig.php
  - src/TheShit/Scaffold/Generators/BlueprintGenerator.php
Expected: 2 files created, passing validation
Timeout: 60s
```

### Testing Task (Validation, Assertions)
```
Task ID: 60
Type: test-api
Command: php artisan test tests/Feature/API/V1ChatCompletionsTest.php
Expected: All tests pass, coverage >= 80%
Timeout: 30s
```

---

## Batch Instructions (Sent to Worker)

Instead of sending tasks one-at-a-time, send batches:

### Batch for Mechanical Worker (Task 56)
```bash
#!/bin/bash
set -e  # Exit on first error

cd ~/Sites/the-shit-scaffold

# Create directory structure
mkdir -p src/TheShit/Scaffold/{Generators,Commands,MCP,Config}
mkdir -p tests/{Feature,Unit}
mkdir -p stubs
mkdir -p bin
mkdir -p database/{migrations,factories}

# Create composer.json
cat > composer.json << 'EOF'
{
  "name": "partridgerocks/the-shit-scaffold",
  "description": "Parameter-driven Laravel code generation for the-shit ecosystem",
  "type": "library",
  "license": "MIT",
  "require": {
    "php": "^8.4",
    "laravel/framework": "^12.0",
    "laravel/blueprint": "^1.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^12.0",
    "pestphp/pest": "^4.0"
  },
  "autoload": {
    "psr-4": {
      "TheShit\\Scaffold\\": "src/"
    }
  }
}
EOF

# Install dependencies
composer install --no-interaction

# Git operations
git add .
git commit -m "feat: initial scaffold package structure"

# Verification
echo "✓ Task 56 complete"
git log --oneline | head -1
```

### Batch for Analysis Worker (Task 57)
```php
<?php
// Mission: Implement ScaffoldConfig class

namespace TheShit\Scaffold\Config;

use Illuminate\Support\Str;

class ScaffoldConfig
{
    private array $config;

    public function __construct(array $config)
    {
        $this->validate($config);
        $this->config = $config;
    }

    public static function fromFile(string $path): self
    {
        $content = file_get_contents($path);
        $config = json_decode($content, true);
        return new self($config);
    }

    public function validate(array $config): void
    {
        // Validate model names (PascalCase)
        // Validate column names (snake_case)
        // Validate relationships exist
        // Validate no naming conflicts
    }

    public function getModels(): array
    {
        return $this->config['models'] ?? [];
    }

    public function getModel(string $name): array
    {
        return $this->config['models'][$name] ?? [];
    }

    public function getSettings(): array
    {
        return $this->config['settings'] ?? [];
    }
}
?>
```

### Batch for Test Runner (Task 60)
```bash
#!/bin/bash
set -e

cd ~/Sites/lexi-agent

# Run API tests with coverage
php artisan test tests/Feature/API/V1ChatCompletionsTest.php \
  --coverage \
  --min=80

# Capture results
echo "✓ All API tests passed"
php artisan test tests/Feature/API/ --compact --list
```

---

## Worker Command Loop

Each persistent worker runs this loop:

```
LOOP:
  1. Check queue for pending tasks
  2. If task found:
     - Mark as "In Progress"
     - Execute batch command
     - If success: Mark "Completed", log time
     - If failure: Mark "Failed", capture error, requeue
  3. Wait 10 seconds
  4. Go to LOOP

TERMINATION:
  - Worker exits when no tasks for 5 minutes
  - Watcher restarts if needed
  - PM archives completed tasks
```

---

## Health Snapshot

Worker health stored as JSON:

```json
{
  "mechanical": {
    "status": "idle",
    "last_task": "56.4",
    "completed": 4,
    "failed": 0,
    "uptime_seconds": 145
  },
  "analysis": {
    "status": "in_progress",
    "current_task": "57",
    "completed": 0,
    "failed": 0,
    "uptime_seconds": 90
  },
  "test-runner": {
    "status": "waiting",
    "last_task": null,
    "completed": 0,
    "failed": 0,
    "uptime_seconds": 30
  },
  "timestamp": "2026-05-31T12:30:00Z"
}
```

**Watcher checks this every 5 minutes:**
- All workers running?
- Any workers stuck (same task > 10 min)?
- Any workers crashed?
- Queue lengths?

---

## Initial Dispatch Order

**T+0: Spawn Persistent Pool**
```
Process A (Mechanical): Lightweight model
Process B (Analysis): BigPickle model
Process C (Test Runner): Lightweight model
```

**T+0: Enqueue Task Batches**
```
Mechanical: Task 56.1-56.4 (directories, composer, git)
Analysis: Task 57-59 (scaffold implementation)
Test: Task 60 (run API tests - blocked until 57-59 done)
```

**T+5min: Watcher Check #1**
- Which tasks completed?
- Any blockers?
- Adjust queue if needed

**T+10min: New Tasks**
```
Mechanical: Task 81.1-81.2, 83.1-83.2, 84.1-84.2 (test skeletons)
Analysis: Task 60-63 (comprehensive tests + hardening)
Test: Run all tests, report coverage
```

**T+15min: PM Cleanup**
- Archive completed tasks
- Summarize progress
- Generate metrics

---

## Monitoring Strategy

### Watcher Agent (Every 5 min)
```
Check ~/Sites/.agent-tasks/agent-state.json

IF any worker.status == "stuck" (same task > 10 min):
  - Report blocker
  - Suggest intervention
  - Optionally retry failed task

IF any worker.status == "crashed":
  - Attempt restart
  - If restart fails, escalate to human

REPORT:
  - % tasks complete
  - Avg task time
  - Queue depth
  - Time to completion estimate
```

### PM Agent (Every 5 min)
```
Read ~/Sites/.agent-tasks/{mechanical,analysis,testing}.queue.md

FOR each completed task:
  - Move from "In Progress" to "Completed"
  - Log timestamp and duration
  - Archive to completed.log

CLEANUP:
  - Remove old archives (> 1 day)
  - Compact queue files
  - Generate metrics:
    * Total tasks: 24
    * Completed: 8
    * In progress: 3
    * Pending: 13
    * Success rate: 100%
    * Avg time per task: 45s
    * ETA to completion: 2h
```

---

## Escalation Logic

**If mechanical worker fails on Task 56.1:**
```
Error: "mkdir: cannot create directory"
Likely cause: Permission denied
Action: Watcher alerts, PM suggests:
  chmod -R 755 ~/Sites/the-shit-scaffold
  (Automatically retry?)
```

**If analysis worker fails on Task 57:**
```
Error: "Fatal error: Call to undefined function"
Likely cause: Blueprint not installed or config invalid
Action: Watcher alerts, human intervention needed
```

**If test runner fails on Task 60:**
```
Error: "Tests failed: 5 failures, 2 errors"
Action: Watcher reports failures, analysis worker reviews + fixes
```

---

## Next: Deploy Workers

Ready to spawn:
```bash
# Mechanical Worker (Lightweight)
claude-code spawn --type=lightweight --name=worker-mechanical --persistent
# Send: QUEUE_STRUCTURE.md batch for Task 56

# Analysis Worker (BigPickle)  
claude-code spawn --type=bigpickle --name=worker-analysis --persistent
# Send: Task 57-59 architecture batch

# Test Runner (Lightweight)
claude-code spawn --type=lightweight --name=worker-test --persistent
# Send: Monitor testing queue
```

After spawn: Watcher + PM agents automatically manage queues every 5 min.
