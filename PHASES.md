# the-shit/scaffold - Build Phases

## Phase 1: Core Build (4 Agents, ~2-3 hours)
**Status:** In Progress (Agents 71-74 working)

Deliverable: Working `scaffold generate` + `scaffold-mcp` server
- [ ] Package structure (Agent 71)
- [ ] Blueprint integration (Agent 72)
- [ ] CLI commands (Agent 73)
- [ ] MCP server (Agent 74)
- [ ] All tests pass
- [ ] All code formatted

---

## Phase 2: Integration & Polish (Thinker work while agents execute)
**Status:** Planning

### 2a. Documentation
- [ ] README with quick start
- [ ] Example configs (Post/Comment, User/Profile, etc.)
- [ ] Convention guide (Filament vs Inertia patterns)
- [ ] API documentation for config schema
- [ ] MCP tool documentation

### 2b. Example Scaffolds
Create `examples/` with real-world configs:
```
examples/
├── blog.json          (Post, Comment, Category)
├── ecommerce.json     (Product, Order, Customer)
├── saas.json          (User, Team, Subscription)
└── README.md
```

### 2c. Error Handling & Validation
- [ ] Validate column types against Blueprint
- [ ] Handle naming conflicts
- [ ] Graceful failure messages
- [ ] Suggest fixes for common mistakes

### 2d. Testing Strategy
- [ ] Unit tests (Config parsing, YAML gen)
- [ ] Integration tests (Blueprint invocation)
- [ ] Feature tests (CLI commands work end-to-end)
- [ ] Edge cases (circular refs, invalid names, etc.)
- [ ] MCP protocol tests

---

## Phase 3: Packagist & Distribution (After Phase 2)
**Status:** Not Started

### 3a. Publishing
- [ ] Tag version v0.1.0
- [ ] Push to github.com/the-shit/scaffold
- [ ] Publish to Packagist (packagist.org)
- [ ] Create GitHub releases with changelog

### 3b. Installation Methods
```bash
# Method 1: Composer require in any project
composer require the-shit/scaffold

# Method 2: Global CLI tool
composer global require the-shit/scaffold

# Method 3: MCP server integration
# Add to ~/.claude/settings.json
```

### 3c. Composer Metadata
- [ ] Valid package name
- [ ] Description and keywords
- [ ] License (MIT)
- [ ] Repository URL
- [ ] Maintainer info

---

## Phase 4: Ecosystem Integration (After Phase 3)
**Status:** Strategy

### 4a. Integration Points

**With Conduit (GitHub automation):**
- Create PR with generated scaffold
- Link to task/issue
- Auto-review generated code

**With Agents (Autonomous dev CLI):**
- Agents can invoke scaffold via MCP
- Auto-scaffold new features
- Part of larger autonomous workflows

**With Review (PR analysis):**
- Post-generation code review
- Convention checking
- Improvement suggestions

**With Chat (Multi-model orchestration):**
- User: "Create a blog module"
- Chat → Scaffold (generate) → Review (analyze) → Conduit (PR)

### 4b. New Features (Phase 4+)
- [ ] Custom generators (not just Blueprint)
- [ ] Preset templates (SPA, API, etc.)
- [ ] Live editing with `--watch`
- [ ] Batch operations (multiple configs)
- [ ] Performance optimization
- [ ] Caching strategy

---

## Phase 5: Advanced Features (Optimization)
**Status:** Backlog

- [ ] Config inheritance/extends
- [ ] Variable substitution in configs
- [ ] Conditional columns (if-then rules)
- [ ] Custom migration templates
- [ ] Resource customization (Filament form builders)
- [ ] Event hooks (pre/post generation)
- [ ] Dry-run mode
- [ ] Rollback capability

---

## Risk Mitigation

**Risk:** Blueprint not installed in target project
- **Mitigation:** Detect, suggest install, provide help

**Risk:** Config validates but generates broken code
- **Mitigation:** Add integration tests, validate YAML output

**Risk:** Multi-project conflicts (files overwritten)
- **Mitigation:** Dry-run, confirmation, backups

**Risk:** Naming collisions (model already exists)
- **Mitigation:** Detect, ask for overwrite, suggest renaming

---

## Success Metrics (Phase 1 Complete)

- ✅ Agents 71-74 all done, tests passing
- ✅ `scaffold generate` works with sample config
- ✅ `scaffold-mcp` runs without errors
- ✅ Code passes Pint formatting
- ✅ All classes loadable via PSR-4
- ✅ Git history clean, commits atomic

---

## Timeline Estimate

- **Phase 1 (Core):** 2-3 hours (agents working now)
- **Phase 2 (Polish):** 2-3 hours (thinker + 1-2 agents)
- **Phase 3 (Publishing):** 1 hour (automation)
- **Phase 4 (Integration):** 2-4 hours (depending on scope)
- **Total MVP:** ~6-10 hours of work spread across team

---

## Next Thinker Action Items (while agents work)

1. **Research Blueprint edge cases**
   - What column types does Blueprint support?
   - Any naming conventions we should enforce?
   - Known limitations?

2. **Design config schema**
   - JSON schema for validation
   - Type definitions
   - Examples

3. **Plan Phase 2 docs**
   - What goes in README?
   - How to structure examples?
   - Convention documentation

4. **Monitor Phase 1 progress**
   - Check every 20 min if agents are blocked
   - Unblock if needed
   - Iterate on specs if ambiguous

5. **Think about error cases**
   - What should NOT be allowed in configs?
   - How to make error messages helpful?
   - Recovery strategies
