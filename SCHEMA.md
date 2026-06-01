# the-shit/scaffold - Config Schema & Architecture

## Config Structure

**File:** `scaffold.json` (or any JSON file)

```json
{
  "settings": {
    "resource_type": "filament",
    "timestamps": true,
    "soft_deletes": false
  },
  "models": {
    "ModelName": {
      "columns": { "name": "type", ... },
      "relationships": { "hasMany": [...], ... },
      "factory_states": ["state1", "state2"],
      "validation_rules": { "field": "rule|rule", ... }
    }
  }
}
```

---

## Column Types (from Blueprint)

**Text:**
- `string` (default 255)
- `text` (unlimited)
- `longText`
- `email`
- `url`
- `uuid`
- `ulid`

**Numeric:**
- `integer`
- `bigInteger`
- `tinyInteger`
- `smallInteger`
- `decimal:8,2` (precision, scale)
- `float`
- `double`

**Boolean/Enum:**
- `boolean`
- `enum:draft,published,archived`

**Date/Time:**
- `date`
- `dateTime` / `timestamp`
- `time`
- `year`

**Special:**
- `json`
- `jsonb`
- `binary`
- `ipAddress`
- `macAddress`

---

## Relationships

### BelongsTo (Foreign Key)
```json
"relationships": {
  "belongsTo": ["User", "Team"]
}
```
Generates:
```php
public function user() { return $this->belongsTo(User::class); }
public function team() { return $this->belongsTo(Team::class); }
```

Migration: `$table->foreignId('user_id')->constrained();`

### HasMany (One-to-Many)
```json
"relationships": {
  "hasMany": ["Comment", "Like"]
}
```

### HasOne (One-to-One)
```json
"relationships": {
  "hasOne": ["Profile"]
}
```

### BelongsToMany (Many-to-Many)
```json
"relationships": {
  "belongsToMany": ["Tag", "Category"]
}
```

Migration: Creates pivot table automatically

---

## Validation Rules

```json
"validation_rules": {
  "title": "required|string|max:255|unique:posts",
  "body": "required|string",
  "published": "boolean",
  "user_id": "required|exists:users,id"
}
```

Used in:
- Form Request classes (if generated)
- Model rules() method (if Laravel 11+)

---

## Factory States

```json
"factory_states": ["published", "archived", "draft"]
```

Generates:
```php
public function published(): static {
  return $this->state(['status' => 'published']);
}
```

---

## Full Example Config

```json
{
  "settings": {
    "resource_type": "filament",
    "timestamps": true,
    "soft_deletes": false
  },
  "models": {
    "Post": {
      "columns": {
        "title": "string",
        "slug": "string",
        "body": "longText",
        "excerpt": "text",
        "published": "boolean",
        "status": "enum:draft,published,archived",
        "user_id": "foreignId"
      },
      "relationships": {
        "belongsTo": ["User"],
        "hasMany": ["Comment"]
      },
      "factory_states": ["published", "draft"],
      "validation_rules": {
        "title": "required|string|max:255",
        "body": "required|string",
        "user_id": "required|exists:users,id"
      }
    },
    "Comment": {
      "columns": {
        "body": "text",
        "post_id": "foreignId",
        "user_id": "foreignId"
      },
      "relationships": {
        "belongsTo": ["Post", "User"]
      }
    },
    "User": {
      "columns": {
        "name": "string",
        "email": "string",
        "password": "string"
      },
      "relationships": {
        "hasMany": ["Post", "Comment"]
      }
    }
  }
}
```

---

## Validation Rules (Config Level)

**Model names:**
- ✅ Must be PascalCase
- ✅ Must be singular (not "Posts", use "Post")
- ✅ Must be unique within config
- ❌ Cannot use reserved words (Model, User, etc.)

**Column names:**
- ✅ Must be snake_case
- ✅ Must be unique within model
- ✅ Cannot override reserved columns (id, created_at, updated_at)
- ❌ Cannot contain special characters

**Relationships:**
- ✅ Related models must exist in config
- ✅ BelongsTo relationships auto-create foreign keys
- ✅ HasMany relationships create inverse BelongsTo
- ❌ Circular relationships not allowed without cycles

**Validation rules:**
- ✅ Must be valid Laravel validation syntax
- ✅ Fields must exist in columns

---

## Generation Logic

### Step 1: Validate Config
```
✅ JSON syntax valid
✅ All required fields present
✅ Model names valid (PascalCase, singular)
✅ Column names valid (snake_case)
✅ Relationships exist
✅ No naming conflicts
```

### Step 2: Process Relationships
```
For each belongsTo:
  - Add {relation}_id column if not exists
  - Create foreign key constraint
  - Generate relationship method

For each hasMany:
  - Create inverse belongsTo in related model
  - Generate relationship method
```

### Step 3: Generate Files
```
For each model:
  - Model class (fillable, casts, relationships)
  - Migration (table + columns + foreign keys)
  - Factory (faker methods, states)
  - Test file (CRUD tests)
  - Filament Resource (form + table)
```

### Step 4: Integrate with Blueprint
```
Convert config to Blueprint YAML format
Call: php artisan blueprint:build
Return array of generated files
```

---

## Output Structure

After generation:
```
app/Models/
  Post.php
  Comment.php
  User.php

database/migrations/
  2026_06_01_xxxxx_create_posts_table.php
  2026_06_01_xxxxx_create_comments_table.php
  2026_06_01_xxxxx_create_users_table.php

database/factories/
  PostFactory.php
  CommentFactory.php
  UserFactory.php

tests/Feature/
  PostTest.php
  CommentTest.php
  UserTest.php

app/Filament/Resources/
  PostResource.php
  CommentResource.php
  UserResource.php
```

---

## Architecture Decisions

### 1. JSON Over YAML
- ✅ Easier for agents to generate/parse
- ✅ No indentation issues
- ✅ Native JavaScript/JSON support
- ✅ Can be generated programmatically
- ❌ Slightly more verbose than YAML

### 2. Blueprint Backend
- ✅ Proven, mature code generator
- ✅ Already handles edge cases
- ✅ Follows Laravel conventions
- ✅ No need to reinvent column handling
- ❌ Adds dependency
- ❌ Blueprint YAML abstraction required

### 3. Relationship Inference
- ✅ Auto-create foreign keys from belongsTo
- ✅ Auto-create inverse relationships
- ✅ Simplify config syntax
- ❌ Less explicit than full Blueprint syntax

### 4. Config Validation First
- ✅ Fail fast before calling Blueprint
- ✅ Better error messages
- ✅ Prevent broken code generation
- ✅ Provide suggestions for fixes

---

## MCP Tool Signatures

### generate(config: string, project_path?: string)
```
Input:
  config: JSON string OR file path
  project_path: target directory (default current)

Output:
{
  status: "success" | "error",
  files: ["app/Models/Post.php", ...],
  message: "15 files generated",
  errors?: ["Field 'title' is required"]
}
```

### validate(config: string)
```
Input:
  config: JSON string OR file path

Output:
{
  valid: true | false,
  errors?: [
    "Model 'Post' name not PascalCase",
    "Column 'user_id' conflicts with relationship"
  ]
}
```

### list_generators()
```
Output:
{
  generators: [
    {
      name: "blueprint",
      types: ["model", "migration", "factory", "test", "resource"],
      supported_resource_types: ["filament", "inertia", "api"]
    }
  ]
}
```

---

## Error Handling Strategy

**Config Errors (agent's problem):**
- Invalid JSON → helpful parse error
- Missing required fields → suggest fix
- Invalid model names → explain convention
- Relationship conflicts → list conflicts, suggest resolution

**Generation Errors (our problem):**
- Blueprint invocation fails → capture error, bubble up
- File write fails → rollback, report which files failed
- Type mismatches → validate config before Blueprint

**User-Friendly Messages:**
```
❌ Error in models.Post.relationships.belongsTo:
   Model "user" does not exist in config.
   Did you mean "User"?
   
   Valid models: [Post, Comment, User]
```

---

## Performance Considerations

- **Config parsing:** O(n) linear, should be instant
- **Validation:** O(n) linear, check all constraints
- **Blueprint invocation:** Depends on Blueprint (~1-5 seconds per config)
- **File I/O:** Negligible
- **Total time:** Should be <10 seconds for config with 10+ models

---

## Security Considerations

- ✅ Validate model names (no command injection)
- ✅ Validate column names (no SQL injection)
- ✅ Sanitize validation rules before code generation
- ✅ Don't eval() anything
- ✅ File paths must be within project directory
- ✅ No arbitrary code execution from config

---

## Future Extensions

**Phase 4+:**
- Inheritance in configs (`"extends": "base_model"`)
- Computed/virtual columns
- Custom observers/events
- Hooks (pre/post generation callbacks)
- Template overrides per project
- Conditional logic in configs
