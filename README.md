# Multi-tenant CRM

A small sales CRM where one installation serves several companies. Leads, pipeline stages and an
activity log, with the tenant boundary enforced in the query layer rather than in each controller.
Built with Laravel 13.

![The pipeline board](docs/screenshots/01-board.png)

## What it does

- **A pipeline board** with five stages, the value in each, and the owner and last activity on
  every card.
- **Leads** with company, contact details, source, value and notes, searchable by name, company
  or email and filterable by owner.
- **An activity log** per lead: calls, emails, meetings and notes, each stamped with who wrote it
  and when. Moving a lead between stages writes its own entry (`Moved from New to Proposal.`).
- **Two workspaces in the demo**, so you can sign in as one company, then the other, and watch
  neither see the other's leads.
- **Tenant isolation at the query layer**, not in the controllers: a global scope on every
  tenant-owned model, a request-scoped context, and validation rules that refuse a stage or an
  owner from another workspace.

| Lead detail | New lead |
| --- | --- |
| ![Lead](docs/screenshots/02-lead.png) | ![New lead](docs/screenshots/03-new-lead.png) |

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | SQLite by default, MySQL/Postgres by changing `.env` |
| Views | Blade, one stylesheet in `public/css/app.css` |
| Tests | PHPUnit 12, 22 tests |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> multi-tenant-crm && cd multi-tenant-crm
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 and sign in with either workspace:

| Workspace | Email | Password |
| --- | --- | --- |
| Northwind Trading | `amira@northwind.example` | `password` |
| Delta Interiors | `omar@delta.example` | `password` |

Every company, person and phone number is invented and every email is on `example.com`.

## How the isolation works

Three pieces, in `app/`:

1. **`Support/TenantContext`** holds the tenant for the current request. It is registered as a
   singleton in `AppServiceProvider`, because a second instance would silently be empty.
2. **`Models/Concerns/BelongsToTenant`** adds a global scope (`where tenant_id = ...`) to every
   query on a tenant-owned model, and stamps `tenant_id` on create. `withoutTenantScope()` is the
   deliberate escape hatch for reports and seeders.
3. **`Http/Middleware/SetTenantFromUser`** fills the context from the signed-in user and returns
   403 for an account with no workspace.

The interesting part is what the tests found. Laravel runs `SubstituteBindings` in the `web`
group, before route middleware, so `Lead $lead` is resolved *before* the tenant middleware runs.
The global scope is therefore not applied at binding time, and a foreign lead resolves fine. The
fix is in `Lead::resolveRouteBinding()`: it falls back to the authenticated user's tenant and
filters explicitly. The scope still applies everywhere else.

Validation is the other half: `Rule::exists('pipeline_stages', 'id')->where('tenant_id', ...)` and
the same for owners, so a crafted form post cannot put a lead into another workspace's stage.

## Tests

```bash
php artisan test
```

22 tests, 57 assertions.

| File | Covers |
| --- | --- |
| `TenantScopeTest` | Scope filtering, no-context behaviour, stamping on create, activities, `runAs` restoring the previous tenant |
| `TenantIsolationTest` | Board, show, edit, update, stage move, activity log, cross-tenant stage and owner on create, owner filter |
| `LeadTest` | Guests redirected, create, edit, search, validation |
| `PipelineTest` | Board grouping and value totals, stage change activity, no-op move, activity timestamps, activity validation |

## Decisions worth arguing about

- **A global scope, not per-query filters.** Forgetting one `->where('tenant_id', ...)` is the
  classic leak, so the default has to be safe. The cost is that every developer needs to know
  `withoutTenantScope()` exists.
- **A shared users table with `tenant_id`, not one database per tenant.** Simpler to run and to
  demo. One database per tenant is the answer at a larger scale, and it would make this global
  scope unnecessary.
- **Tenant from the signed-in user, not from the subdomain.** A subdomain reads better in a real
  product; it also needs wildcard DNS and a resolution step that has nothing to do with the point
  of this repo.
- **Stage moves write an activity.** A CRM that cannot answer "who moved this and when" is a
  spreadsheet.

## If this went to production

Move the tenant resolution in front of route binding properly (a global middleware that runs
before `SubstituteBindings`), add policies for per-user permissions inside a workspace, add soft
deletes for leads, and put a unique index on `(tenant_id, email)` so the same company cannot be
entered twice.

## License

MIT. See [LICENSE](LICENSE).
