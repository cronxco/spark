# CLAUDE.md

This file provides guidance to Claude Code ([claude.ai/code](http://claude.ai/code)) when working with code in this repository.

## Quick Start (TL;DR)

**Spark** is a Laravel 13 + Livewire 3 integration platform that connects external services (health, finance, media, etc.) and transforms their data into a unified event/object/block system using a sophisticated job pipeline.

## Development Commands

### Running the Application

```bash
# Run all services (using Laravel Sail)
sail up -d
sail artisan horizon
sail artisan pail --timeout=0
sail npm run dev
```

### Testing

```bash
# Run all tests
sail artisan test

# Run a single test
sail artisan test --filter TestName

# Run specific test suite

sail artisan test tests/Feature
sail artisan test tests/Unit
```

### Code Quality

```bash
# Format with Duster (includes Pint + more)
sail bin duster fix

# Lint check only (no changes)
sail bin duster lint
```

### Database

```bash
sail artisan migrate
sail artisan migrate:fresh --seed
sail artisan migrate:rollback
```

### Queue Management

```bash
# Horizon is preferred for queue management
sail artisan horizon

# Monitor queue health
sail artisan queue:monitor

# Clear failed jobs
sail artisan queue:flush
```

### Git Conventions

- **Gitmoji**: Use semantic emojis in commit messages following [gitmoji.dev](https://gitmoji.dev/) conventions
- **Commit Format**: `{emoji} {descriptive message}`
- **Branch from dev:** the dev branch is our primary development branch, new feature branches should be created from `dev` and NOT `main`.
- **Versioning depends on gitmoji:** The gitmoji are really important as our CI/CD pipeline uses them to automatically determine version number increments.

## Architecture

> **Full Documentation**: See [`docs/Architecture/`](docs/Architecture/) for comprehensive architecture documentation.

### Core Data Model

The data model follows a hierarchical structure:

```
IntegrationGroup (stores OAuth tokens/credentials)
  └─> Integration (specific instance: Monzo account, Spotify profile)
      └─> EventObject (entities: bank account, playlist, device)
          └─> Event (timestamped data points: transaction, play, workout)
              └─> Block (data visualizations for specific time periods)
```

**Critical:** EventObjects are scoped by `user_id` only (NOT `integration_id`). They are identified by: `user_id`, `concept`, `type`, `title` and are shared across integrations for the same user.

**Learn more:**

- [Events](docs/Architecture/EVENTS.md) - Timestamped data points with actor/target pattern
- [Objects](docs/Architecture/OBJECTS.md) - User-scoped entities (EventObjects)
- [Blocks](docs/Architecture/BLOCKS.md) - Aggregated visualizations and displays
- [Relationships](docs/Architecture/RELATIONSHIPS.md) - Typed connections between models

### Integration System

**Plugin-based architecture** for connecting external services (Monzo, Oura, Spotify, GitHub, etc.).

**Key Concepts:**

- **PluginRegistry**: Central registry (`app/Integrations/PluginRegistry.php`)
- **Plugin Types**: `OAuthPlugin`, `WebhookPlugin`, `ManualPlugin`, `ApiKeyPlugin`
- **Domains**: `health`, `money`, `media`, `knowledge`, `online`
- **Configuration**: Action types, block types, object types, instance types

**Value Formatters** allow custom display formatting via Blade templates:

```php
// Duration formatting
'value_formatter' => '{{ format_duration($value) }}'

// Currency with symbol
'value_formatter' => '£{{ number_format($value, 2) }}'

// Word replacement
'value_formatter' => '@if($value == 5)Exceptional@elseif($value == 4)Strong@else{{ $value }}@endif'
```

Available variables: `$value` (after value_multiplier), `$unit`

**Learn more:**

- [Integration Plugins](docs/Architecture/INTEGRATION_PLUGINS.md) - Plugin system and implementation
- [Jobs](docs/Architecture/JOBS.md) - Fetch and processing job architecture
- [Scheduled Updates](docs/Architecture/SCHEDULED_INTEGRATION_UPDATES.md) - Automatic update system
- [REST API, Mobile API, and MCP](docs/API/README.md) - External programmatic access

### Advanced Features

**Semantic Search**

- Natural language queries using OpenAI embeddings and pgvector
- See [SEMANTIC_SEARCH.md](docs/Architecture/SEMANTIC_SEARCH.md)

**Places & Locations**

- PostGIS-based geographic tracking with geocoding and visit detection
- See [PLACES.md](docs/Architecture/PLACES.md)

**Media Management**

- Spatie Media Library with MD5-based deduplication
- **Always use `MediaDownloadHelper`** for attaching media
- Files stored once in S3, referenced by multiple models
- See [MEDIA.md](docs/Architecture/MEDIA.md)

**Action Progress Tracking**

- Real-time updates for long-running tasks
- See [ACTION_PROGRESS.md](docs/Architecture/ACTION_PROGRESS.md)

**Task Pipeline**

- Extensible system for automated tasks triggered by events/objects/blocks
- See [TASK_PIPELINE.md](docs/Architecture/TASK_PIPELINE.md)

**Playwright Browser Automation**

- JavaScript-heavy sites, robot detection bypass, cookie management
- See [PLAYWRIGHT.md](docs/Architecture/PLAYWRIGHT.md)

### UI & Display Systems

**Cronx Design Framework**

- The Cronx Design Framework (CDF) is the only source of design rules for Spark web and Spark iOS. Spark keeps no design rules of its own in this repo
- Read the [CDF](https://github.com/cronxco/design/blob/main/DESIGN_LANGUAGE.md) before any UI work; section 17 covers what is specific to Spark. The installed version is at `node_modules/@cronxco/design/DESIGN_LANGUAGE.md`, and the `design` MCP server in `.mcp.json` searches it
- Themes, fonts, domain colours, corners and shadows come from the `@cronxco/design` package, imported in `resources/css/app.css`. Don't redefine them
- If a rule looks wrong for Spark, propose a change in `cronxco/design` rather than writing an exception here

**Spotlight Command Palette**

- Keyboard-driven navigation: `Cmd+K` / `Ctrl+K`
- Modes: `>` (actions), `#` (tags), `$` (metrics), `@` (integrations), `!` (admin), `?` (help)
- See [SPOTLIGHT.md](docs/Architecture/SPOTLIGHT.md)

**Block Cards**

- Each layout draws the main value and content only, inside `<x-block-card.shell>` (CDF 17.3)
- See [BLOCKS.md](docs/Architecture/BLOCKS.md)

**Card Streams**

- Instagram Stories-like UI for contextual, interactive cards
- See [CARD_STREAMS.md](docs/Architecture/CARD_STREAMS.md)

### Infrastructure

**Notifications**

- Real-time in-app and email with user preferences
- See [NOTIFICATIONS.md](docs/Architecture/NOTIFICATIONS.md)

**Soft Deletes**

- Recovery support across all core models
- See [SOFT_DELETES.md](docs/Architecture/SOFT_DELETES.md)

**Tags**

- Spatie Laravel Tags for categorizing events and objects
- See [TAGS.md](docs/Architecture/TAGS.md)

**Testing**

- PHPUnit organization and patterns
- See [TESTING.md](docs/Architecture/TESTING.md)

## Common Tasks

### Creating EventObjects

EventObjects are **user-scoped, NOT integration-scoped**:

```php
// ✅ CORRECT: Query by user_id, concept, type, title
$eventObject = EventObject::firstOrCreate(
    [
        'user_id' => $integration->user_id,
        'concept' => 'user',
        'type' => 'fetch_user',
        'title' => 'Fetch',
    ],
    [
        'time' => now(),
        'metadata' => ['service' => 'fetch'],
    ]
);

// ❌ INCORRECT: Do NOT use integration_id
$eventObject = EventObject::firstOrCreate(
    [
        'user_id' => $integration->user_id,
        'integration_id' => $integration->id, // This column doesn't exist!
        'concept' => 'user',
        'type' => 'fetch_user',
    ],
    [...]
);
```

### Creating Relationships

See [RELATIONSHIPS.md](docs/Architecture/RELATIONSHIPS.md) for full documentation.

```php
use App\Models\Relationship;

// Directional relationship
Relationship::createRelationship([
    'user_id' => $user->id,
    'from_type' => EventObject::class,
    'from_id' => $sourceObject->id,
    'to_type' => EventObject::class,
    'to_id' => $targetObject->id,
    'type' => 'linked_to',
]);

// Query relationships
$object->relatedObjects()->get();
$object->relatedObjects('linked_to')->get();
```

**Available Types**: `linked_to`, `related_to`, `caused_by`, `part_of`, `similar_to`, `transferred_to`

### Adding Integration Plugins

See [INTEGRATION_PLUGINS.md](docs/Architecture/INTEGRATION_PLUGINS.md) for full guide.

1. Create plugin class in `app/Integrations/{Service}/`
2. Extend `OAuthPlugin`, `WebhookPlugin`, or `ManualPlugin`
3. Define action types, block types, object types, instance types
4. Register in `IntegrationServiceProvider::boot()`
5. Create fetch and processing jobs

### Creating Jobs

See [JOBS.md](docs/Architecture/JOBS.md) for full patterns.

- Extend `BaseFetchJob` for data fetching
- Use `EnhancedIdempotency` trait for uniqueness
- Implement `getServiceName()`, `getJobType()`, `fetchData()`, `dispatchProcessingJobs()`

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to enhance the user's satisfaction building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4.15
- laravel/framework (LARAVEL) - v12
- laravel/horizon (HORIZON) - v5
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- laravel/socialite (SOCIALITE) - v5
- livewire/livewire (LIVEWIRE) - v3
- livewire/volt (VOLT) - v1
- laravel/mcp (MCP) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v13
- prettier (PRETTIER) - v3
- tailwindcss (TAILWINDCSS) - v4

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove it works. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure - don't create new base folders without approval.
- Do not change the application's dependencies without approval.
- Do not create or modify models or migrations without explicit approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `vendor/bin/sail npm run build`, `vendor/bin/sail npm run dev`, or `vendor/bin/sail composer run dev`. Ask them.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.
- You should obey the document folder structure.

=== boost rules ===

## Laravel Boost

- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan

- Use the `list-artisan-commands` tool when you need to call an Artisan command to double check the available parameters.

## URLs

- Whenever you share a project URL with the user you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain / IP, and port.

## Tinker / Debugging

- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.

## Reading Browser Logs With the `browser-logs` Tool

- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)

- Boost comes with a powerful `search-docs` tool you should use before any other approaches. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation specific for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- The 'search-docs' tool is perfect for all Laravel related packages, including Laravel, Inertia, Livewire, Filament, Tailwind, Pest, Nova, Nightwatch, etc.
- You must use this tool to search for Laravel-ecosystem documentation before falling back to other approaches.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic based queries to start. For example: `['rate limiting', 'routing rate limiting', 'routing']`.
- Do not add package names to queries - package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax

- You can and should pass multiple queries at once. The most relevant results will be returned first.

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit"
3. Quoted Phrases (Exact Position) - query="infinite scroll" - Words must be adjacent and in that order
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit"
5. Multiple Queries - queries=\["authentication", "middleware"\] - ANY of these terms

=== php rules ===

## PHP

- Always use curly braces for control structures, even if it has one line.

### Constructors

- Use PHP 8 constructor property promotion in `__construct()`.
    - <code-snippet>public function \_\_construct(public GitHub $github) { }</code-snippet>
- Do not allow empty `__construct()` methods with zero parameters.

### Type Declarations

- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<code-snippet name="Explicit Return Types and Method Params" lang="php"> protected function isAccessible(User $user, ?string $path = null): bool { ... } </code-snippet>

## Comments

- Prefer PHPDoc blocks over comments. Never use comments within the code itself unless there is something _very_ complex going on.

## PHPDoc Blocks

- Add useful array shape type definitions for arrays when appropriate.

## Enums

- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

=== sail rules ===

## Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands\*\* with `vendor/bin/sail`. Examples:
- Run Artisan Commands: `vendor/bin/sail artisan migrate`
- Install Composer packages: `vendor/bin/sail composer install`
- Execute node commands: `vendor/bin/sail npm run dev`
- Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

## Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the **minimum** number of tests needed to ensure code quality and speed. Use `vendor/bin/sail artisan test` with a specific filename or filter.

=== laravel/core rules ===

## Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Database

- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `vendor/bin/sail artisan make:model`.

### APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

### Controllers & Validation

- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

### Queues

- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

### Authentication & Authorization

- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

### URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

### Configuration

- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

### Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

### Vite Error

- If you receive an "Illuminate\\Foundation\\ViteException: Unable to locate file in Vite manifest" error, you can run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

=== laravel/v12 rules ===

## Laravel 12

- Use the `search-docs` tool to get version specific documentation.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

### Laravel 12 Structure

- No middleware files in `app/Http/Middleware/`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- **No app\\Console\\Kernel.php** - use `bootstrap/app.php` or `routes/console.php` for console configuration.
- **Commands auto-register** - files in `app/Console/Commands/` are automatically available and do not require manual registration.

### Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 11 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== livewire/core rules ===

## Livewire Core

- Use the `search-docs` tool to find exact version specific documentation for how to write Livewire & Livewire tests.
- Use the `vendor/bin/sail artisan make:livewire [Posts\CreatePost]` artisan command to create new components
- State should live on the server, with the UI reflecting it.
- All Livewire requests hit the Laravel backend, they're like regular HTTP requests. Always validate form data, and run authorization checks in Livewire actions.

## Livewire Best Practices

- Livewire components require a single root element.
- Use `wire:loading` and `wire:dirty` for delightful loading states.
- Add `wire:key` in loops:

    ```blade
    @foreach ($items as $item)
        <div wire:key="item-{{ $item->id }}">
            {{ $item->name }}
        </div>
    @endforeach
    ```

- Prefer lifecycle hooks like `mount()`, `updatedFoo()` for initialization and reactive side effects:

<code-snippet name="Lifecycle hook examples" lang="php"> public function mount(User $user) { $this->user = $user; } public function updatedSearch() { $this->resetPage(); } </code-snippet>

## Testing Livewire

<code-snippet name="Example Livewire component test" lang="php"> Livewire::test(Counter::class) ->assertSet('count', 0) ->call('increment') ->assertSet('count', 1) ->assertSee(1) ->assertStatus(200); </code-snippet>

```
<code-snippet name="Testing a Livewire component exists within a page" lang="php">
    $this->get('/posts/create')
    ->assertSeeLivewire(CreatePost::class);
</code-snippet>
```

=== livewire/v3 rules ===

## Livewire 3

### Key Changes From Livewire 2

- These things changed in Livewire 2, but may not have been updated in this application. Verify this application's setup to ensure you conform with application conventions.
    - Use `wire:model.live` for real-time updates, `wire:model` is now deferred by default.
    - Components now use the `App\Livewire` namespace (not `App\Http\Livewire`).
    - Use `$this->dispatch()` to dispatch events (not `emit` or `dispatchBrowserEvent`).
    - Use the `components.layouts.app` view as the typical layout path (not `layouts.app`).

### New Directives

- `wire:show`, `wire:transition`, `wire:cloak`, `wire:offline`, `wire:target` are available for use. Use the documentation to find usage examples.

### Alpine

- Alpine is now included with Livewire, don't manually include Alpine.js.
- Plugins included with Alpine: persist, intersect, collapse, and focus.

### Lifecycle Hooks

- You can listen for `livewire:init` to hook into Livewire initialization, and `fail.status === 419` for the page expiring:

<code-snippet name="livewire:load example" lang="js"> document.addEventListener('livewire:init', function () { Livewire.hook('request', ({ fail }) => { if (fail && fail.status === 419) { alert('Your session expired'); } });

```
Livewire.hook('message.failed', (message, component) => {
    console.error(message);
});
```

}); </code-snippet>

=== volt/core rules ===

## Livewire Volt

- This project uses Livewire Volt for interactivity within its pages. New pages requiring interactivity must also use Livewire Volt. There is documentation available for it.
- Make new Volt components using `vendor/bin/sail artisan make:volt [name] [--test] [--pest]`
- Volt is a **class-based** and **functional** API for Livewire that supports single-file components, allowing a component's PHP logic and Blade templates to co-exist in the same file
- Livewire Volt allows PHP logic and Blade templates in one file. Components use the `@volt` directive.
- You must check existing Volt components to determine if they're functional or class based. If you can't detect that, ask the user which they prefer before writing a Volt component.

### Volt Functional Component Example

<code-snippet name="Volt Functional Component Example" lang="php"> @volt <?php

use function Livewire\\Volt{state, computed};

state(\['count' => 0\]);

$increment = fn () => $this->count++;$decrement = fn () => $this->count--;

$double = computed(fn () => $this->count \* 2); ?>

<div> <h1>Count: {{ $count }}</h1> <h2>Double: {{ $this->double }}</h2> <button wire:click="increment">+</button> <button wire:click="decrement">-</button> </div> @endvolt </code-snippet>

### Volt Class Based Component Example

To get started, define an anonymous class that extends Livewire\\Volt\\Component. Within the class, you may utilize all of the features of Livewire using traditional Livewire syntax:

<code-snippet name="Volt Class-based Volt Component Example" lang="php"> use Livewire\\Volt\\Component;

new class extends Component { public $count = 0;

```
public function increment()
{
    $this->count++;
}
```

} ?>

<div> <h1>{{ $count }}</h1> <button wire:click="increment">+</button> </div> </code-snippet>

### Testing Volt & Volt Components

- Use the existing directory for tests if it already exists. Otherwise, fallback to `tests/Feature/Volt`.

<code-snippet name="Livewire Test Example" lang="php"> use Livewire\\Volt\\Volt;

test('counter increments', function () { Volt::test('counter') ->assertSee('Count: 0') ->call('increment') ->assertSee('Count: 1'); }); </code-snippet>

<code-snippet name="Volt Component Test Using Pest" lang="php"> declare(strict_types=1);

use App\\Models{User, Product}; use Livewire\\Volt\\Volt;

test('product form creates product', function () { $user = User::factory()->create();

```
Volt::test('pages.products.create')
    ->actingAs($user)
    ->set('form.name', 'Test Product')
    ->set('form.description', 'Test Description')
    ->set('form.price', 99.99)
    ->call('create')
    ->assertHasNoErrors();

expect(Product::where('name', 'Test Product')->exists())->toBeTrue();
```

}); </code-snippet>

### Common Patterns

<code-snippet name="CRUD With Volt" lang="php"> <?php

use App\\Models\\Product; use function Livewire\\Volt{state, computed};

state(\['editing' => null, 'search' => ''\]);

$products = computed(fn() => Product::when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%") )->get());

$edit = fn(Product $product) => $this->editing = $product->id;$delete = fn(Product $product) => $product->delete();

?>

<!-- HTML / UI Here --> </code-snippet>

<code-snippet name="Real-Time Search With Volt" lang="php"> <flux:input wire:model.live.debounce.300ms="search" placeholder="Search..." /> </code-snippet>

<code-snippet name="Loading States With Volt" lang="php"> <flux:button wire:click="save" wire:loading.attr="disabled"> <span wire:loading.remove>Save</span> <span wire:loading>Saving...</span> </flux:button> </code-snippet>

=== pint/core rules ===

## Laravel Pint Code Formatter

- You must run `vendor/bin/sail bin pint --dirty` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test`, simply run `vendor/bin/sail bin pint` to fix any formatting issues.

=== phpunit/core rules ===

## PHPUnit Core

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `vendor/bin/sail artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.

### Marking Test Methods (Critically Important)

- PHPUnit 13 **removed support for the `/** @test *\/` docblock annotation**. Mark every test method with the `#[Test]` attribute instead:

```php
use PHPUnit\Framework\Attributes\Test;

#[Test]
public function it_does_the_thing(): void { ... }
```

- A method marked only with `@test` and not prefixed `test` is **silently not discovered** — it does not fail, it simply never runs, and `artisan test` reports "No tests found" for that file. Treat "No tests found" as a bug in the test file, never as a passing result.
- Every test in the repo now uses `#[Test]` (the old `@test` files were converted in October 2026). CI fails on a zero-test run and on any non-zero PHPUnit exit, so a crash or bootstrap error no longer reads as green.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should test all of the happy paths, failure paths, and weird paths.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files, these are core to the application.

### Running Tests

- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `vendor/bin/sail artisan test`.
- To run all tests in a file: `vendor/bin/sail artisan test tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `vendor/bin/sail artisan test --filter=testName` (recommended after making a change to a related file).

=== tailwindcss/core rules ===

## Tailwind Core

- Use Tailwind CSS classes to style HTML, check and use existing tailwind conventions within the project before writing your own.
- Offer to extract repeated patterns into components that match the project's conventions (i.e. Blade, JSX, Vue, etc..)
- Think through class placement, order, priority, and defaults - remove redundant classes, add classes to parent or child carefully to limit repetition, group elements logically
- You can use the `search-docs` tool to get exact examples from the official documentation when needed.

### Spacing

- When listing items, use gap utilities for spacing, don't use margins.

    ```
      <code-snippet name="Valid Flex Gap Spacing Example" lang="html">
          <div class="flex gap-8">
              <div>Superior</div>
              <div>Michigan</div>
              <div>Erie</div>
          </div>
      </code-snippet>
    ```

### Dark Mode

- If existing pages and components support dark mode, new pages and components must support dark mode in a similar way, typically using `dark:`.

=== tailwindcss/v4 rules ===

## Tailwind 4

- Always use Tailwind CSS v4 - do not use the deprecated utilities.
- `corePlugins` is not supported in Tailwind v4.
- In Tailwind v4, configuration is CSS-first using the `@theme` directive — no separate `tailwind.config.js` file is needed. <code-snippet name="Extending Theme in CSS" lang="css"> @theme { --color-brand: oklch(0.72 0.11 178); } </code-snippet>
- In Tailwind v4, you import Tailwind using a regular CSS `@import` statement, not using the `@tailwind` directives used in v3:

<code-snippet name="Tailwind v4 Import Tailwind Diff" lang="diff">

- @tailwind base;
- @tailwind components;
- @tailwind utilities;

- @import "tailwindcss"; </code-snippet>

### Replaced Utilities

- Tailwind v4 removed deprecated utilities. Do not use the deprecated option - use the replacement.
- Opacity values are still numeric.

| Deprecated | Replacement | |------------+--------------| | bg-opacity-_ | bg-black/_ | | text-opacity-_ | text-black/_ | | border-opacity-_ | border-black/_ | | divide-opacity-_ | divide-black/_ | | ring-opacity-_ | ring-black/_ | | placeholder-opacity-_ | placeholder-black/_ | | flex-shrink-_ | shrink-_ | | flex-grow-_ | grow-_ | | overflow-ellipsis | text-ellipsis | | decoration-slice | box-decoration-slice | | decoration-clone | box-decoration-clone | </laravel-boost-guidelines>
