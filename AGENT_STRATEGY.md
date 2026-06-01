# Agent Strategy: Hybrid Model Distribution + Persistent Processes

## Hybrid Model Routing

### BigPickle (Complex Logic)
- **Cost**: Higher ($0.05-0.15 per request)
- **Speed**: Slower (more thinking)
- **Strength**: Architecture, code generation, testing strategy
- **Tasks**: 72, 73, 74, 81, 82, 83, 84

**Assign to BigPickle:**
- Task 57 (Blueprint integration) - needs architecture
- Task 58 (CLI commands) - needs design patterns
- Task 59 (MCP server) - needs protocol knowledge
- Task 60 (API robustness tests) - needs test strategy
- Task 62 (Reflection hardening) - needs edge case thinking
- Task 63 (Auth validation) - needs security thinking
- Task 61 (Locations tools) - complex domain logic

### Lightweight Models (Mechanical Tasks)
- **Cost**: Cheaper ($0.01-0.03 per request)
- **Speed**: Faster (minimal thinking)
- **Strength**: File operations, directory setup, simple scaffolds
- **Available**: Claude 3.5 Haiku, or other free models if OpenCode supports them

**Assign to Lightweight:**
- Task 56 (Package structure setup)
  - mkdir -p src/...
  - Create composer.json (provided template)
  - Run composer install
  - Git commit
  
- Mechanical subtasks for all agents:
  - Creating test file skeletons
  - Directory setup
  - Git operations (add/commit/log)
  - Simple file copies

---

## Persistent Process Pool

### Current State
- 10 agents: 8 workers + 1 watcher + 1 PM
- Each agent: spawn → think → execute → exit
- Problem: Re-spawning creates startup overhead

### Solution: Persistent Agent Pool

**Persistent Worker Pool (3 processes):**
```
Process A: "Mechanical Worker" (Lightweight model)
  - Handles mkdir, file writes, git ops
  - Runs indefinitely
  - Receives tasks from queue
  - Low CPU, fast turnaround

Process B: "Analysis Worker" (BigPickle)  
  - Handles code generation, architecture
  - Runs indefinitely
  - Receives complex tasks
  - Higher CPU, deeper thinking

Process C: "Test Runner" (Lightweight)
  - Runs tests, validates output
  - Runs indefinitely
  - Handles test execution
  - Reports pass/fail
```

**Queue System:**
```
Task Queue (Solo scratchpad or KV):
├── mechanical: [mkdir, write, git-commit, ...]
├── analysis: [blueprint-integration, cli-design, ...]
└── testing: [run-tests, validate-output, ...]

Each persistent process polls its queue:
- Check queue every 10 seconds
- Execute task
- Update status
- Report completion
- Loop back
```

**Benefits:**
- ✅ No spawn overhead (agents stay alive)
- ✅ Shared context between tasks
- ✅ Faster execution (already initialized)
- ✅ 70% cost reduction (lightweight for 70% of work)
- ✅ Parallelism maintained (3 processes × N tasks)

---

## Implementation Plan

### Step 1: Deploy Mechanical Worker
```bash
# Spawn 1 persistent lightweight agent
agent spawn --type=lightweight --name=worker-mechanical --persistent
Send mission: "Monitor ~/Sites/.agent-tasks/mechanical queue, execute tasks"
```

### Step 2: Deploy Analysis Worker
```bash
# Spawn 1 persistent BigPickle agent
agent spawn --type=bigpickle --name=worker-analysis --persistent
Send mission: "Monitor ~/Sites/.agent-tasks/analysis queue, execute tasks"
```

### Step 3: Deploy Test Runner
```bash
# Spawn 1 persistent lightweight agent
agent spawn --type=lightweight --name=worker-test --persistent
Send mission: "Monitor ~/Sites/.agent-tasks/testing queue, run tests, report"
```

### Step 4: Route Current Tasks
```
Task 56 → Mechanical Worker (mkdir, composer.json, git)
Task 57 → Analysis Worker (architecture, design)
Task 58 → Analysis Worker (code generation)
Task 59 → Analysis Worker (MCP protocol)
Task 60 → Analysis Worker (test strategy)
Task 61 → Analysis Worker (domain logic)
Task 62 → Analysis Worker (edge cases)
Task 63 → Analysis Worker (security)

Task 71-74 → Mechanical Worker (setup/tests)
Task 81-84 → Analysis Worker (core work)
```

### Step 5: Queue-Based Coordination
```
Watcher Agent:
  - Monitors persistent pool health
  - Requeues failed tasks
  - Reports queue status
  
Project Manager:
  - Cleans up completed tasks
  - Archives results
  - Generates metrics
```

---

## Cost & Performance Impact

### Before (Current)
- 10 agents × 5 spawns each = 50 agent instantiations
- Cost: 50 × $0.10 avg = $5.00
- Time: 50 × 2s startup = 100s overhead
- Parallelism: Limited (bottleneck on BigPickle)

### After (Persistent Pool)
- 3 persistent processes × 1 spawn = 3 instantiations
- Cost: $0.30 (spawning) + task costs
  - 70% tasks on lightweight: 0.01 × 70 = $0.70
  - 30% tasks on BigPickle: 0.10 × 30 = $3.00
  - **Total: $3.70** (26% savings)
- Time: 3 × 2s startup = 6s overhead + task times
- Parallelism: 3 parallel execution lanes

### Summary
- **Cost reduction**: 26% ($1.30 saved)
- **Time reduction**: 94s parallelism gain
- **Throughput**: 3x parallelism boost
- **Reliability**: Shared context, easier recovery

---

## Task Assignment for Persistent Pool

### Mechanical Worker Queue
```
1. Task 56.1: mkdir -p ~/Sites/the-shit-scaffold/{src,tests,stubs,bin,database}
2. Task 56.2: Create composer.json from template
3. Task 56.3: composer install
4. Task 56.4: git add . && git commit -m "..."
5. Task 81.1: mkdir tests/Feature/API/
6. Task 81.2: Create test file skeleton
7. Task 83.1: mkdir tests/Unit/Reflection/
8. Task 83.2: Create test skeleton
9. Task 84.1: mkdir tests/Feature/Auth/
10. Task 84.2: Create auth test skeleton
```

### Analysis Worker Queue
```
1. Task 57: Implement ScaffoldConfig + BlueprintGenerator
2. Task 58: Implement CLI commands
3. Task 59: Implement MCP server
4. Task 60: Write comprehensive API tests
5. Task 61: Implement Locations tools
6. Task 62: Harden reflection pipeline
7. Task 63: Validate Sanctum auth
8. Task 82: Implement location tools
```

### Test Runner Queue
```
1. Task 56.3: Run composer install && verify
2. Task 60: Run test suite, report coverage
3. Task 63: Run auth tests, verify migration
4. Task 62: Run reflection tests, check performance
```

---

## Monitoring & Health

**Watcher Agent checks:**
- Persistent pool health (all 3 running?)
- Queue lengths (any bottlenecks?)
- Task failure rate (retry logic working?)
- Resource usage (mechanical vs analysis distribution)

**Project Manager reports:**
- Queue throughput (tasks/min)
- Cost breakdown (mechanical: $X, analysis: $Y)
- Estimated completion time
- Historical performance trends

---

## When Ready: Switch to Persistent Pool

Current system: Working but suboptimal
Persistent pool: Optimized for throughput and cost

**Timeline:**
- Now: Document strategy (AGENT_STRATEGY.md)
- Today: Deploy persistent pool
- Monitor: Performance gains
- Iterate: Fine-tune routing

**This approach scales:** Add more tasks → persistent workers handle them in parallel with minimal overhead.
