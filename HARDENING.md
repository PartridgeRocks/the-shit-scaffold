# Autonomous Agent System - Hardening Strategy

## Phase 1: Agent Autonomy (Remove Interactive Prompts)

### Current Problem
- Agents running in OpenCode CLI ask for permission on every file access
- Each permission request halts execution
- Results in ~30-60 second latency per agent operation

### Solution: Pre-Stage Environment + Credentials

**For Scaffold Agents (71-74):**
```bash
# 1. Pre-create directory structure
mkdir -p ~/Sites/the-shit-scaffold/{src/TheShit/Scaffold/{Generators,Commands,MCP,Config},tests,stubs,bin,app,database}

# 2. Set ownership/permissions to allow full access
chmod 755 ~/Sites/the-shit-scaffold
chmod -R 755 ~/Sites/the-shit-scaffold/*

# 3. Create .env.agent for agent credentials
echo "AGENT_MODE=autonomous" > ~/Sites/the-shit-scaffold/.env.agent
chmod 644 ~/Sites/the-shit-scaffold/.env.agent

# 4. Pre-install dependencies (parallel with agent work)
cd ~/Sites/the-shit-scaffold && composer install --no-interaction &
```

**For Lexi Agents (81-84):**
```bash
# Same structure but for lexi-agent project
mkdir -p ~/Sites/lexi-agent/.agent-workspace
chmod -R 755 ~/Sites/lexi-agent/.agent-workspace
```

---

## Phase 2: Execution Speed (Parallel Batching)

### Current Problem
- Agents receive one instruction at a time
- Each instruction completes before next starts
- Sequential execution = wasted parallelism

### Solution: Command Batching

**Batch Structure for Agent 71:**
```
BATCH_COMMANDS=[
  "cd ~/Sites/the-shit-scaffold",
  "mkdir -p src/TheShit/Scaffold/{Generators,Commands,MCP,Config} tests stubs bin",
  "cat > composer.json << 'EOF'\n{...}\nEOF",
  "composer install --no-interaction",
  "git add .",
  "git commit -m 'feat: scaffold package structure'",
  "git log --oneline | head -1"
]
```

**Execution:** Send all at once, agents execute sequentially but in one go without waiting for input.

**Speedup:** 3-5x faster (eliminates roundtrip latency)

---

## Phase 3: Failure Recovery (Checkpoints)

### Current Problem
- If agent fails mid-task, no recovery mechanism
- Work lost, must restart from scratch
- No audit trail of what happened

### Solution: Checkpoint System

**Checkpoint Structure:**
```
~/Sites/the-shit-scaffold/.checkpoints/
├── task-56-composer.json
├── task-56-directories.done
├── task-56-composer-install.done
├── task-57-scaffold-config.php
├── task-57-blueprint-generator.php
└── .last-checkpoint (contains resume point)
```

**Recovery Logic:**
1. Agent starts Task 56
2. Creates composer.json → writes `.checkpoints/task-56-composer.json`
3. Creates directories → writes `.checkpoints/task-56-directories.done`
4. If fails at composer install, Agent checks `.last-checkpoint`
5. Resumes from last success, skips completed steps
6. No wasted work

**Implementation:**
```php
// In ScaffoldGenerator
private function createCheckpoint($task, $step, $data) {
    $path = ".checkpoints/task-$task-$step.done";
    file_put_contents($path, json_encode($data));
    file_put_contents(".checkpoints/.last-checkpoint", "$task:$step");
}

private function getLastCheckpoint() {
    return file_get_contents(".checkpoints/.last-checkpoint");
}

private function skipCompletedSteps($task) {
    $checkpoints = glob(".checkpoints/task-$task-*.done");
    return array_map(fn($p) => basename($p), $checkpoints);
}
```

---

## Implementation Order

### Step 1: Autonomy (NOW)
```bash
# Pre-stage scaffold environment
mkdir -p ~/Sites/the-shit-scaffold/{src/TheShit/Scaffold/{Generators,Commands,MCP,Config},tests,stubs,bin,database/migrations,database/factories}
chmod -R 755 ~/Sites/the-shit-scaffold

# Pre-stage lexi environment
mkdir -p ~/Sites/lexi-agent/.agent-workspace
chmod -R 755 ~/Sites/lexi-agent/.agent-workspace

# Pre-install dependencies (non-blocking)
(cd ~/Sites/the-shit-scaffold && composer install --no-interaction > /dev/null 2>&1) &
(cd ~/Sites/lexi-agent && composer install --no-interaction > /dev/null 2>&1) &
```

**Impact:** Agents no longer ask for permission, can write directly

### Step 2: Batching (IMMEDIATE)
Send agents these batch instructions instead of sequential ones:
```
Agent 71: Create composer.json + directories + composer install + commit (all at once)
Agent 81: Create test file skeleton + run first test batch (all at once)
```

**Impact:** 3-5x execution speedup

### Step 3: Checkpoints (IF NEEDED)
Only implement if agents start failing mid-task. Otherwise, keep simple.

**Impact:** Graceful recovery from failures

---

## Success Metrics

After hardening:
- ✅ Agents execute autonomously (no permission prompts)
- ✅ Agents execute in batches (faster throughput)
- ✅ Agents can recover from failures (resilience)
- ✅ Watcher reports clean operation (no blockers)
- ✅ PM cleans up automatically (organized)

## Timeline

- **Now**: Pre-stage environment (5 min)
- **Immediate**: Re-brief agents with batch commands (1 min)
- **Monitor**: 5-min checkpoints for recovery (ongoing)
- **Result**: Full system operational within 30 minutes
