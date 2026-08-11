# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Vendor source is the source of truth

`vendor/statamic/cms/` is on disk and version-exact. Read it before answering any question about how Statamic behaves. Documentation describes intent; the source describes behavior, and most time lost in this repo has been in the gap between the two.

Two habits that matter:

- **Grep past the obvious layer.** A gate, a config key, or a fallback is often one layer deeper than where you'd expect it. Example: "is Forms Pro-only?" — `CP/Navigation/CoreNav.php` and `Policies/FormPolicy.php` both show no Pro check, which reads as "no." The actual gate is `Http/Controllers/CP/Forms/FormsController.php:128,139` — `$this->authorizeProIf(Form::all()->count() >= 1)`, i.e. Solo allows exactly one form. Stopping at the first two files produced a confidently wrong answer.
- **Verify config keys against the class that reads them.** Statamic silently ignores unknown keys rather than erroring. `resources/forms/inquiry.yaml` needs `html:` for a custom email template — `view:` is accepted, ignored, and falls back to the automagic template (`Statamic\Forms\Email::addViews()`).

`php artisan tinker --execute="..."` is the fastest way to confirm a behavior against real content. Use it to resolve blueprints, check URIs, and run the real Mail pipeline rather than reasoning about them.

## Commands

```bash
composer setup                       # install, .env, key, migrate, npm install, build
composer dev                         # artisan dev — serve + vite + queue together
composer test                        # config:clear then artisan test

php artisan test                     # full suite
php artisan test --filter=SomeTest   # single test class or method
php artisan test tests/Feature/X.php # single file

php artisan statamic:stache:clear    # REQUIRED after any raw edit to content/ or resources/
./please <command>                   # Statamic's artisan wrapper (same kernel, Statamic commands)

npm run dev                          # vite dev server
npm run build                        # production assets
```

`tests/` currently holds only the stock `ExampleTest.php` scaffolding in `Unit/` and `Feature/`.

## The Stache

Statamic is flat-file but **not** uncached. Content on disk is invisible until the Stache re-syncs. Any change made outside the control panel — writing, renaming, or deleting under `content/`, `resources/blueprints/`, `resources/fieldsets/`, `resources/forms/`, or `storage/forms/` — must be followed by `php artisan statamic:stache:clear`.

Skipping it produces phantom state: the CP once showed 15 form submissions whose files no longer existed, because they'd been removed with `rm` instead of through Statamic.

Never `rm` Statamic content files with a glob. `storage/forms/inquiry/1786480067.6585.yaml` is a committed sample submission and must survive test cleanup.

## Content architecture

All content lives in `content/` as YAML/Markdown. Field *definitions* live in `resources/`. These are separate concerns and mixing them up is the most common failure mode here.

**Blueprints and fieldsets.** `resources/fieldsets/common.yaml` holds the shared field definitions (`title`, `content`, `template`, `slug`). Both entry blueprints reference them per-field:

```yaml
-
  handle: title
  field: common.title      # resolved by Fields::getReferencedField()
```

Per-field references are used rather than `- import: common` because `projects/project.yaml` interleaves its own fields between the shared ones and puts `slug` in the sidebar tab — a wholesale import would dictate placement. Optional `config:` on a reference overrides individual keys.

Editing `common.yaml` changes every blueprint that references it. Check both before changing a shared field.

**Structure trees key on entry IDs, not slugs.** `content/trees/collections/pages.yaml` and `content/trees/navigation/main.yaml` must contain UUIDs. A slug reference fails silently: the root is always `tree[0]` whether or not the reference resolves, so a single-entry tree appears to work while a second entry causes URI resolution to swap or 404.

**Navigation handles come from the filename**, not the `title:` key inside. `content/navigation/main.yaml` → handle `main` → `{{ nav:main }}`. `title:` is CP display text only.

**Pages are entries, not routes.** The `pages` collection is structured (`structure.root: true`, `route: '{parent_uri}/{slug}'`), so the first tree item is the site root and any second top-level entry gets `/{slug}` automatically. Do not add `Route::statamic()` entries for pages — `routes/web.php` is intentionally empty of them.

## Forms

Form config and form fields live in two different files, and only one of them defines field types:

- `resources/forms/inquiry.yaml` — config: `store`, `honeypot`, `email` (`to`, `from`, `subject`, `html`)
- `resources/blueprints/forms/inquiry.yaml` — **the only place field types are read from** (`Form::blueprint()` → `Blueprint::find('forms.'.$handle)`)

A `fields:` block in the form YAML is inert. Its presence causes submissions to store as `{}` with no error.

Other constraints:

- `from:` must use Antlers — `{{ email }}`. Bare `{email}` throws `Email "{ email }" does not comply with addr-spec of RFC 2822`.
- The `projects` field is the `entries` relationship fieldtype. It augments to a `StatusQueryBuilder`, which the automagic email template cannot render (`htmlspecialchars(): Argument #1 must be of type string`). Hence `resources/views/forms/inquiry-email.antlers.html`, which special-cases `fieldtype == "entries"` to print titles. Relationship fields also cannot be looped in the email *subject*, where they're unresolved.
- Submissions land in `storage/forms/<handle>/`.
- `to:` is still the placeholder `hello@example.com`, and `MAIL_MAILER=log`.

## Views

Antlers only (`.antlers.html`) — there is no Blade in this project. `layout.antlers.html` wraps everything and holds the site nav inline.

`partials/field.antlers.html` renders one styled form control and is the single home for the shared Tailwind class string. It branches on a `type` param rather than taking slot markup: paired partial calls (`{{ partial:x }}...{{ /partial:x }}`) collide with unpaired calls to the same partial in one template, and Antlers silently swallows the markup between them.

Frontend interactivity is Alpine, imported in `resources/js/site.js` (not `app.js`). The taxonomy filter on the home page is client-side `x-show` only — every project ships to the browser, and there is no URL state.

## API

`routes/api.php` exists only because `bootstrap/app.php` declares `api:` in `withRouting()` — the Laravel skeleton ships neither. Routes there are already `/api`-prefixed; do not repeat the prefix in the route definition.

The `api` middleware group has **no rate limit by default** in Laravel 11+ — `throttle:` is filtered in only when `throttleApi()` is called. `/api/projects/stats` uses a named limiter registered in `AppServiceProvider::boot()` (`Limit::perSecond(1, 10)` keyed by IP) applied per-route.

Query Statamic entries via the facade — `Statamic\Facades\Entry::whereCollection('projects')`. The `Statamic\Entries\Entry` class has no such static method. `$entry->value('tech_stack')` returns raw term slugs with no Term hydration.

Note that Statamic's own REST API is disabled (`config/statamic/api.php`), CORS defaults to `allowed_origins => ['*']` for `api/*`, and unmatched non-API URLs are caught by Statamic's frontend controller and rendered as an HTML 404, so `shouldRenderJsonWhen()` does not apply to them.

## Project intent

This is a portfolio piece demonstrating Statamic + Laravel competence to a technical reader, not a product. Prefer the idiomatic, control-panel-managed Statamic approach over hand-rolled workarounds even when the workaround is shorter — the CP-managed version is the thing being demonstrated. Where a shortcut is deliberate, mark it with a `ponytail:` comment naming the ceiling and the upgrade path.

`README.md` documents which requirements the project covers and how.
