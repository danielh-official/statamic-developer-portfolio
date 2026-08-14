# Statamic Developer Portfolio

This project demonstrates how to build a developer portfolio on Statamic, leveraging its flat-file CMS capabilities while integrating dynamic features through Laravel.

> [!NOTE]
> A developer portfolio is chosen for simplicity.
>
> Realistically, you're more likely to build a company's website with this, due to the fact that Statamic Pro costs at least $349 per site.

## Goal

Instead of building a typical blog, build a dynamic portfolio where your work is managed via Statamic’s flat-file CMS, while dynamic features (like project interest forms or GitHub stats) use native Laravel routes and controllers.

### **Why This is Great Practice**

- **Statamic Flat-File Basics:** You’ll create collections (Projects, Articles) and global sets (Site Settings, Social Links) without needing a database for basic content.
- **Antlers vs. Blade:** Practice using Statamic's **Antlers** templating engine alongside or inside **Blade** views.
- **Laravel Integration:** Combine Statamic’s entry fetching with custom Laravel routes, Alpine.js/Vue, or Livewire for dynamic interactions.

## Requirements

### **Project Showcase Collection (Statamic)**

Set up a `projects` collection with fields for:

- Project Name & Tagline
- Featured Image
- Tech Stack (Taxonomy: Laravel, Vue, Tailwind, etc.)
- Markdown / Bard content field for deep dives.

### **Dynamic "Request a Demo" or "Contact" Form (Laravel)**

- Let visitors submit an inquiry for a project using Statamic's built-in **Forms** feature or a native Laravel controller with form validation.

### **Taxonomy Filtering (Antlers / Blade)**

- Create a filterable grid where clicking a tech stack (e.g., `#Laravel`) lists all matching projects using Statamic’s built-in taxonomy tag (`{{ taxonomy:tech_stack }}`).

### **Custom API Route (Laravel)**

- Add a custom Laravel API route (`/api/projects/stats`) that reads your Statamic collection entries via `Statamic\Entries\Entry::whereCollection('projects')` and returns total counts or featured tech breakdown as JSON.

## How Are These Requirements Met?

The decisions behind each requirement, and where the implementation diverges from the brief above. Views are Antlers throughout — there is no Blade in this project.

### **Project Showcase Collection (Statamic)**

A `projects` collection whose `project` blueprint holds Project Name, Tagline, Featured Image, Tech Stack and a Markdown content field. Blueprints are edited in the control panel — the three dots next to **Save & Publish** → **Edit Blueprint** — and land on disk at `resources/blueprints/collections/projects/project.yaml`.

**Shared fields live in a fieldset.** `title`, `content`, `template` and `slug` are defined once in `resources/fieldsets/common.yaml` and referenced per-field from both the page and project blueprints:

```yaml
- handle: title
  field: common.title
```

**Tech Stack is a taxonomy**, not a tag list, so terms get their own URLs (`route: '/tech-stack/{slug}'` in `content/taxonomies/tech_stack.yaml`).

_Allow Creating New Terms_ is a config option on the **terms fieldtype inside the blueprint**, not on the taxonomy — it defaults to on.

### **Dynamic "Request a Demo" or "Contact" Form (Laravel)**

Statamic's built-in Forms rather than a hand-rolled Laravel controller.

**Solo allows exactly one form.** A second one requires Pro. The gate is `authorizeProIf(Form::all()->count() >= 1)` in Statamic's `FormsController`; the **Create Form** button won't appear otherwise.

Form config and form fields live in two different files, and only one of them defines field types:

| File                                      | Holds                                                          |
| ----------------------------------------- | -------------------------------------------------------------- |
| `resources/forms/inquiry.yaml`            | `store`, `honeypot`, `email` (`to`, `from`, `subject`, `html`) |
| `resources/blueprints/forms/inquiry.yaml` | the fields                                                     |

A `fields:` block in the _form_ YAML is inert. Submissions then store as `{}` with no error raised.

The form carries an `entries` relationship field for the project being asked about. That augments to a query builder, which Statamic's automagic email template cannot stringify, so `resources/views/forms/inquiry-email.antlers.html` renders it explicitly. Mail is `MAIL_MAILER=log` and `to:` is still a placeholder.

### **Taxonomy Filtering (Antlers)**

`{{ taxonomy:tech_stack }}` renders the filter buttons; Alpine toggles `x-show` on the project list. Alpine is imported in `resources/js/site.js` — the Statamic starter's entry point, not Laravel's `app.js`.

The user can also click on a tech stack to visit its page.

### **Custom API Route (Laravel)**

`GET /api/projects/stats` → `{"total":2,"tech_stack":{"laravel":1,"react":1,"react-native":1,"ios":1,"android":1}}`

Three corrections to the brief above, each of which costs time to discover:

1. **`Statamic\Facades\Entry`, not `Statamic\Entries\Entry`.** The class has no `whereCollection()` static method; the facade does.
2. **Don't repeat the prefix.** Laravel's `api:` routing already applies `/api`, so the route is `Route::get('projects/stats', ...)`. Writing `/api/projects/stats` there produces `/api/api/projects/stats`.
3. **`routes/api.php` doesn't exist in a fresh Laravel 11+ skeleton.** It needs an `api:` line in `withRouting()` in `bootstrap/app.php`. (`php artisan install:api` also works, but drags in Sanctum, which nothing here needs.)
    - **Note**: Sanctum is for applying authentication to APIs, but I settle for making it a public API and _rate limiting_ it instead.

**The endpoint is rate limited**, because the `api` middleware group carries no throttle by default in Laravel 11+ — `throttle:` is only applied if `throttleApi()` is called. A named limiter registered in `AppServiceProvider` caps it at one request per 10 seconds per IP.

`tests/Feature/ProjectStatsApiTest.php` covers both: the payload is asserted against the content files on disk rather than against the Stache that produced it, and the 429 is asserted directly.
