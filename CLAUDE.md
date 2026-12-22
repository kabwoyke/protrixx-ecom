# CLAUDE.md

## Project
A reusable e-commerce base for Kenyan businesses. One core codebase, customised per client through settings, themes and feature flags. Payments use M-Pesa (Safaricom Daraja API).

**Deployment model:** single-tenant. Each client gets their own deployment, database, `.env` and M-Pesa credentials. This is not a multi-tenant SaaS.

## Stack
| Layer | Choice |
|---|---|
| Language | PHP 8.3+ |
| Framework | Laravel 13 |
| Database | MySQL 8 or MariaDB (InnoDB) |
| Admin panel | Filament 5 |
| Storefront | Blade, Livewire 4, Tailwind CSS 4, Vite |
| Queue, cache, session | `database` driver (Redis optional) |
| Tests / style | Pest, Laravel Pint, Larastan |
| Packages | spatie/laravel-permission, spatie/laravel-settings, spatie/laravel-medialibrary |
| Local dev | Native PHP, Composer, Node, MySQL (Herd, Laragon or XAMPP with PHP 8.3+) |

**No Docker.** Do not add Dockerfiles, Compose files or Laravel Sail.

Before adding a package, check that it supports the installed Laravel, Filament and Livewire versions.

## Commands
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
npm run dev
php artisan queue:work
php artisan schedule:work
php artisan test
./vendor/bin/pint
```

## Laravel Boost
Boost is the AI development tool for this project (dev dependency only).
```bash
composer require laravel/boost --dev
php artisan boost:install      # select Claude Code
php artisan boost:update       # after adding or upgrading packages
```
- Use **Search Docs** before writing Laravel, Livewire, Filament, Tailwind or Pest code. It does not cover Daraja, so check Safaricom's documentation for M-Pesa.
- Use **Database Schema** before writing migrations or queries.
- Use **Last Error**, **Read Log Entries** and **Browser Logs** when debugging.
- Keep project notes outside the `<laravel-boost-guidelines>` block, which Boost rewrites. Commit this file.
- Extra guidelines go in `.ai/guidelines/`, for example `payments.md`. Custom skills go in `.ai/skills/{name}/SKILL.md`.
- If the Boost tools are missing, run `claude mcp add -s local -t stdio laravel-boost php artisan boost:mcp`.
- Do not point Boost at a production database.

## Architecture

### Folder layout
```
app/
  Domain/
    Catalog/      products, categories, variants, stock
    Cart/         cart and pricing
    Orders/       orders, status transitions
    Payments/     gateway contract, M-Pesa driver
    Shipping/     delivery zones and fees
    Customers/
  Filament/       admin resources and pages
  Livewire/       storefront components
  Support/        Money, phone formatting, theming
themes/
  default/        views, css, theme.json
  {client}/       only the files that differ from default
config/
  shop.php        feature flags and defaults
  mpesa.php       Daraja settings read from .env
```

### Code rules
- Controllers and Livewire components stay thin. Business logic goes in Action classes (`PlaceOrder`, `ConfirmPayment`).
- Money is stored as integer cents. Never use floats. Order totals are rounded to whole shillings because STK Push takes whole amounts.
- Order and payment statuses are PHP enums. Status changes go through one Action that checks the transition is allowed.
- Call `env()` only inside `config/` files.
- Validate every request with Form Requests or Livewire rules. Authorise admin actions with policies.
- Order items copy the product name, SKU and unit price, so later edits don't change old orders.

### Customisation layers
Use the first layer that can do the job.

1. **Settings** (admin editable): store name, logo, colours, contacts, social links, tax, delivery zones, homepage sections.
2. **Feature flags** (`config/shop.php`): guest checkout, coupons, reviews, variants, pickup, wishlist.
3. **Theme** (`themes/{client}`): view and CSS overrides. Views fall back to `default`.
4. **Client module** (`app/Client/`): code for one client, hooked in through events, contracts and service bindings.

**Never write `if ($client === 'x')` in core code, and never edit core files for one client.** If two clients need the same thing, move it into core behind a feature flag.

Each client repository keeps the core as an `upstream` remote and merges tagged releases. Client changes stay inside `themes/{client}`, `app/Client/` and `.env`.

## UI design
The storefront must look polished and be mobile first, as most shoppers will be on phones. Build it with Tailwind CSS 4 and Livewire 4, using Alpine (bundled with Livewire) for small interactions. No Bootstrap or jQuery.

### Design tokens
Each theme defines its look in CSS, so a client rebrand needs no markup changes:
```css
@import "tailwindcss";

@theme {
  --color-brand: #0f766e;
  --color-brand-contrast: #ffffff;
  --color-accent: #f59e0b;
  --color-surface: #ffffff;
  --color-muted: #f5f5f4;
  --color-ink: #1c1917;
  --font-sans: "Inter", ui-sans-serif, system-ui, sans-serif;
  --radius-card: 1rem;
}
```
Use `bg-brand`, `text-ink` and `rounded-card`, never hard-coded colours in views. Brand colours saved in admin settings override these CSS variables at runtime. Self-host fonts.

### Visual style
- Clean and spacious: consistent spacing, large product photos, one primary button per screen.
- Product grid: 2 columns on phones, 3 on tablets, 4 on desktop. Fixed image ratio (4:5).
- Soft borders and shadows, subtle transitions, and respect `prefers-reduced-motion`.

### Shared components (`resources/views/components/ui/`)
button, input, select, badge, price, product-card, quantity-stepper, drawer, modal, toast, skeleton, empty-state, breadcrumbs, order-timeline.

Build these first and reuse them. Do not repeat long class strings across pages.

### Key screens
| Screen | Must have |
|---|---|
| Home | Hero banner, category tiles, featured and new products, trust strip |
| Category and search | Live filters and sorting, filters in a drawer on phones, pagination |
| Product | Image gallery, variant picker, stock state, sticky "Add to cart" on phones |
| Cart | Slide-over drawer, quantity changes without reload, delivery estimate |
| Checkout | Single page, few fields, order summary, M-Pesa phone input with format hint |
| Payment waiting | "Check your phone" steps, countdown, `wire:poll`, then success, failure or retry |
| Order tracking | Status timeline and receipt |

### Interaction and quality
- Use `wire:navigate` for page changes, `wire:loading` on every action and lazy-loaded components with skeletons.
- Disable the Pay button while a request runs.
- Every list has empty, loading and error states. Validation errors appear beside the field.
- Accessibility: WCAG AA contrast, keyboard use, visible focus, labels on inputs, alt text.
- Performance: responsive WebP images, lazy loading, small JavaScript.
- Check each screen at 360px, 768px and 1280px before calling it done.

## Data model
| Table | Key columns |
|---|---|
| users | name, email, phone, password |
| categories | parent_id, name, slug, is_active |
| products | name, slug, description, is_active, is_featured |
| category_product | category_id, product_id |
| product_variants | product_id, sku, price, stock, reserved, attributes (json) |
| carts, cart_items | session_id or user_id, variant_id, qty |
| orders | number, user_id (nullable), customer_name, phone, email, status, delivery_zone_id (nullable), delivery_zone_name, delivery_address, delivery_note (nullable), subtotal, delivery_fee, discount, tax, total, access_token |
| order_items | order_id, variant_id, name, sku, unit_price, qty |
| payments | order_id, gateway, amount, phone, status, merchant_request_id, checkout_request_id (unique), mpesa_receipt (unique, nullable), result_code, result_desc |
| payment_logs | payment_id (nullable), direction, payload (json), ip |
| delivery_zones | name, fee, is_active |
| coupons | code, type, value, expires_at, usage_limit |

Every product has at least one variant, so stock and price live in one place.

Order status: `pending_payment → paid → processing → shipped → delivered`, plus `cancelled`, `expired`, `refunded` and `needs_review`.

Payment status: `initiated → pending → success | failed | timeout`.

## M-Pesa design

### Contract
```php
interface PaymentGateway
{
    public function initiate(Order $order, string $phone): Payment;
    public function query(Payment $payment): PaymentResult;
}
```
`MpesaGateway` is the first driver. Checkout code depends only on the interface.

### Environment variables
```
MPESA_ENV=sandbox
MPESA_CONSUMER_KEY=
MPESA_CONSUMER_SECRET=
MPESA_SHORTCODE=
MPESA_TILL_NUMBER=
MPESA_PASSKEY=
MPESA_TYPE=paybill            # paybill | till
MPESA_CALLBACK_URL=https://example.co.ke/payments/callback
MPESA_CALLBACK_SECRET=
```

### Endpoints
Base URL: `https://sandbox.safaricom.co.ke` or `https://api.safaricom.co.ke`

- Token: `GET /oauth/v1/generate?grant_type=client_credentials` (cache it for slightly less than its lifetime)
- STK Push: `POST /mpesa/stkpush/v1/processrequest`
- STK Query: `POST /mpesa/stkpushquery/v1/query`

Request details:
- `Password` = base64(shortcode + passkey + timestamp). `Timestamp` is `YmdHis` in Africa/Nairobi.
- Paybill: `CustomerPayBillOnline`, `PartyB` = shortcode.
- Till: `CustomerBuyGoodsOnline`, `PartyB` = till number.
- Normalise phone numbers to `2547XXXXXXXX` or `2541XXXXXXXX`.

### Flow
1. Customer submits checkout. In one transaction, create the order and reserve stock (lock the variant rows).
2. Send the STK Push and save the payment as `pending` with its `CheckoutRequestID`.
3. Show a waiting screen that polls our server, not Daraja.
4. The callback arrives. Log the raw payload, queue `ProcessStkCallback` and respond at once.
5. The job matches `CheckoutRequestID`, checks the amount, confirms with STK Query, then marks the payment and order.
6. If no callback arrives, a scheduled job runs STK Query for pending payments.
7. Unpaid orders expire after a set time and release their stock.

### Payment rules (do not break)
- The callback URL is public. **Never mark an order paid from the callback alone.** Confirm with STK Query first.
- Callback route: `/payments/callback/{secret}`, exempt from CSRF. Keep "mpesa" and "safaricom" out of the URL, as developers report Daraja rejecting such URLs.
- Processing is idempotent: lock the payment row and ignore anything already final. Duplicate callbacks must not reduce stock or send messages twice.
- A missing callback or a query that says "still processing" means **unknown**, not failed. Query again later.
- Block a second STK Push while one is pending for the same order.
- A wrong amount, or a success that arrives after the order expired and stock is gone, goes to `needs_review` and alerts the admin.
- Rate limit STK initiation per phone and per IP.
- Never log consumer secrets, passkeys or tokens. Mask phone numbers in application logs.

## Implementation phases
Work on one phase at a time. A phase is done when its checks pass. Do not start the next one until then. Tick boxes as you go.

### Phase 0: Foundation
- [x] Create the Laravel project, `.env.example`, Git repository
- [x] Install Laravel Boost and confirm its tools work in Claude Code
- [x] Install Filament, Pest, Pint, Larastan and the Spatie packages
- [x] Admin login with `owner` and `staff` roles
- [x] `Money` and phone number helpers with unit tests
- [x] CI that runs tests and Pint
- [x] Tailwind design tokens, storefront layout and shared UI components

**Done when:** a fresh clone installs with the commands above and tests pass.

### Phase 1: Catalog and admin
- [x] Migrations, models, factories and seeders for categories, products, variants
- [x] Filament resources with image uploads and stock fields
- [x] Storefront: home, category, product page, search

**Done when:** an owner can add a product in admin and see it on the storefront.

### Phase 2: Cart and checkout
- [x] Guest and logged-in cart, merged on login
- [x] Delivery zones and fee calculation
- [x] `PlaceOrder` Action with stock reservation and server-side price recalculation

**Done when:** tests show an order can be placed, the last item cannot be sold twice, and tampered prices are ignored.

### Phase 3: M-Pesa payments
- [x] `PaymentGateway` contract and `MpesaGateway`
- [x] STK Push, callback route, queued processing, STK Query
- [x] Waiting screen with retry
- [x] Scheduled jobs for reconciliation and expiry
- [x] Admin payment list, logs and a `needs_review` queue

**Done when:** `Http::fake()` tests cover success, user cancel, insufficient funds, timeout, duplicate callback, forged callback, wrong amount and late success, and one sandbox payment works end to end over a public HTTPS URL.

**Still open (2026-12-22):** the fake-HTTP tests pass; the sandbox payment over public HTTPS has not been run. Phase 3 is not done until it has.

### Phase 4: Orders and notifications
- [ ] Admin order management and status transitions
- [ ] Order tracking by secure link, customer account and history
- [ ] Email and SMS notifications, queued, with a swappable SMS driver
- [ ] Printable receipt
- [ ] Sales and stock reports

**Done when:** a paid order can be followed from payment to delivery.

### Phase 5: Customisation engine
- [ ] Settings pages for branding, contacts and homepage sections
- [ ] Theme loader with fallback to `default`
- [ ] Feature flags in `config/shop.php`
- [ ] `php artisan shop:install` (creates owner, seeds settings, picks a theme)
- [ ] A second sample theme to prove the system

**Done when:** a new brand can be set up without editing any core file.

### Phase 6: Hardening and launch
- [ ] Security review: authorisation, rate limits, uploads, headers, `composer audit`
- [ ] Indexes, eager loading, caching, image sizes
- [ ] SEO: meta tags, sitemap, product structured data
- [ ] Privacy policy, terms and consent wording (Kenya Data Protection Act, 2019)
- [ ] Backups, error tracking, uptime check, deployment script

**Done when:** the new-client checklist below works on a clean server.

### Later, only if a client needs it
C2B for manual Paybill or Till payments, M-Pesa refunds (reversal), coupons, reviews, card gateway, multiple branches, mobile API.

## New client checklist
1. Create the client repository from the latest core tag.
2. Set up the server: Nginx or Apache, PHP-FPM, MySQL, SSL. Point the web root at `public/`.
3. Fill in `.env`. Set `APP_DEBUG=false`.
4. Run `composer install --no-dev -o`, `npm run build`, `php artisan migrate --force`, `php artisan shop:install`, `php artisan optimize`.
5. Keep `queue:work` running with Supervisor and add cron: `* * * * * php artisan schedule:run`.
6. Add the theme, logo, products and delivery zones.
7. Get the client's own Paybill or Till and Daraja production credentials (go-live approval). Start early, as this depends on Safaricom.
8. Make a small real payment and confirm it appears in the client's M-Pesa statement.

On shared cPanel hosting, run the queue from cron with `queue:work --stop-when-empty`.

## Working rules for Claude
- Read this file first and state which phase you are in.
- Write tests with each feature, especially for money, stock and payments.
- Run `php artisan test` and `./vendor/bin/pint` before calling a task done.
- Use Boost's Search Docs for framework and package APIs, and official Safaricom docs for Daraja.
- Ask before changing the stack, the data model or the payment rules.
- Never commit `.env` or real credentials.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
