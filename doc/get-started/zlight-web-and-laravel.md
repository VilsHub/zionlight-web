# Zion Light Web and Laravel

Laravel and Zion Light Web both build websites in PHP, but Laravel brings a tool for almost every job while Zion Light Web keeps to pages, guards, forms and SQL. You write more yourself, and there is less to learn.

The tables map each Laravel feature to its Zion Light Web equivalent. **Status** reads:

- **Yes**: Zion Light Web has it.
- **Partial**: it covers part of it, with more manual steps.
- **Gap**: it lacks it. You write it yourself or add a Composer package.
- **Not required**: the feature solves a problem that Zion Light Web does not have, because of how it works.

## Pages and routes

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Page routes | `routes/web.php`, one call per route | [`pages.php`](../guides/page-routing.md), one entry per page with its contents, layout, title, guard and data | Yes |
| Values in an address | `{id}` with `where()` | `;id:[0-9]+`, read from `$page->params` | Yes |
| Route groups | `Route::prefix()` and `middleware()` around the routes | [Groups](../guides/page-routing.md#pages-that-share-something) that go by the address, so a page added later is covered wherever you write it | Yes |
| Named routes | `route()` | [`$page->url()`](../guides/page-routing.md#links-to-a-page) | Yes: for pages. API routes have no names |
| Route model binding | A model in the method's arguments is looked up for you | A [`data` function](../guides/page-routing.md#load-data-before-the-page) looks it up and answers 404 | Partial: a few manual lines |
| List of routes | `artisan route:list` | [`zlight check:pages`](../guides/page-routing.md#check-the-file), which also names missing files and guards | Yes: for pages, not API routes |
| Route, config and view caching | `artisan optimize` | None | Not required: the page list and settings are plain PHP files, and no view is compiled |
| API routes | `routes/api.php` | [`handlers/api.php`](../guides/api-routes.md) with `get`, `post`, `put` and `delete` | Yes: there is no `PATCH` helper |
| API resources | Classes that shape models into JSON | `json_encode()` on the rows your query returns | Not required: a row is already a plain array of the columns you chose |
| CORS | `config/cors.php` | [Headers you send](../guides/api-routes.md#calls-from-another-origin-cors) in the API handler | Partial: written by hand |
| Rate limiting | `throttle` middleware | [`RateLimit::check()`](../guides/rate-limiting.md) in a route or as a guard | Yes |

## Views

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Template engine | Blade, compiled to PHP | [Plain PHP](../guides/layouts-and-sections.md) | Not required: PHP does the printing, loops and conditions |
| Escaping | `{{ $value }}` escapes for you | `htmlspecialchars()` around each value | Partial: a value you forget is not escaped |
| Layouts and sections | `@extends`, `@section`, `@yield` | `section()` and `content()` of `$page`, filled from `pages.php` | Yes |
| Components and slots | `<x-alert>` with attributes and slots | A section file, or PHP's `include` | Partial: no attributes or slots |
| Asset bundling | Vite | Files in `public/assets/`, served as they are | Not required: plain CSS and JavaScript need no build. Changed files get no new name for the browser's cache |
| Interactive pages | Livewire or Inertia, added as packages | [vUX](https://docs.vilshub.net/vux/) in the browser, with API routes behind it | Partial: you connect the two yourself |

## Requests and forms

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Reading input | `$request->input()` | [`Request::data()`](../guides/requests.md), one method per source | Yes |
| Validation | Rules in a form request or `validate()` | [`Validator`](../guides/validation.md), with the same rules as vUX's form validator in the browser | Partial: fewer rules. Database checks such as `unique` go in a `callBack` |
| Old input and error messages | `old()`, `@error` | [Kept in the session](../guides/forms.md) by your controller | Partial: a few manual lines |
| CSRF protection | Checked on every web form | [`CSRF::putNodeToken()`](../guides/forms.md#the-token) in the form and `CSRF::validateToken()` in the handler | Partial: a handler that does not call it is not protected |
| Sessions | File, database, Redis and other stores | [`Session`](../guides/sessions-and-access.md#session-values), on PHP's own sessions | Partial: the store is set in `php.ini`, and there are no flash values |
| Uploads and file storage | `Storage`, with local and cloud disks | [`FileSystem::upload()`](../guides/requests.md#uploads) | Partial: local folders only |

## Access

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Middleware | Runs before and after a request, on any route | [Guards](../guides/sessions-and-access.md#pages-for-members) before a page. An API method calls its own check | Partial: nothing runs after, and API routes are not covered by guards |
| Signing in | `Auth`, and starter kits with ready pages | [Your own login method](../guides/sessions-and-access.md#sign-in), or the ready-made ones of `AuthTrait` | Partial: no login pages, password reset or email verification |
| API tokens and social login | Sanctum, Passport and Socialite | [`ApiToken`](../guides/api-tokens.md), and [`SocialLogin`](../guides/social-login.md) on the package league/oauth2-client | Yes |
| Roles and permissions | Gates and policies | [`authorization.php`](../guides/sessions-and-access.md#roles-and-permissions) with a method you write, or `authorize()` of `AuthTrait` | Partial: by role, with no rules per record |
| Password hashing | `Hash` | `Hasher`, or PHP's `password_hash()` | Yes |
| Encryption | `Crypt` | [`Crypt`](../guides/encryption.md) | Yes |

## Database

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| ORM | Eloquent models, relations and eager loading | [SQL in a queries bank](../guides/database.md), run by a model | Not required: you write the join, so there are no relations to load |
| Query builder | `DB::table()->where()` | SQL with placeholders | Not required: SQL is the query language |
| Transactions | `DB::transaction()` | [`startTransaction()`, `commit()`, `rollBack()`](../guides/database.md#transactions) | Yes |
| Migrations | Versioned steps that can be rolled back | [One `.sql` file per table](../guides/schemas-and-seeding.md), built and rebuilt from the terminal | Partial: a live table is changed with your own `ALTER TABLE` |
| Seeders and factories | Classes, with related models | [Seeders](../guides/schemas-and-seeding.md#fake-rows) with made-up values | Partial: one table at a time |
| Moving data | None built in | [`export:data` and `import:data`](../guides/schemas-and-seeding.md#move-data-between-machines) | Yes: built in |
| Pagination | `paginate()` with ready links | [`Paginator::read()`](../guides/pagination.md) with ready links | Yes |
| Database systems | MySQL, MariaDB, PostgreSQL, SQLite and SQL Server | MySQL and compatible servers | Partial |

## Behind the scenes

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Dependency injection | A container with bindings and service providers | [Constructors filled in by type](../guides/controllers-and-services.md#what-a-constructor-can-ask-for) | Partial: no bindings for interfaces |
| Facades | `Cache::get()` in front of the container | Plain static classes, such as `Session::get()` | Not required |
| Queues and jobs | Workers for slow tasks, in a database, Redis and others | [`Queue::add()`](../guides/queues.md) and `php zlight work`, in MySQL | Yes |
| Scheduled tasks | `Schedule`, started by one cron entry | [`config/schedule.php`](../guides/scheduled-tasks.md), started by one cron entry | Yes |
| Events and broadcasting | Listeners, and WebSockets through Reverb | [`Events`](../guides/events.md) with listeners and jobs. No WebSockets | Partial: live updates need an outside service |
| Mail and notifications | `Mail`, `Notification` | [`Mail`](../guides/mail.md) with layouts. SMS and other channels are your own code | Partial |
| Cache | `Cache`, with several stores | [`Cache`](../guides/cache.md), in files | Partial: servers do not share it |
| HTTP client | `Http` | [`HttpClient`](../guides/http-client.md) | Yes |
| Translations | `__()` and language files | [`t()`](../guides/translations.md) and language files | Yes |
| Error pages and API errors | An exception handler and error views | [`ErrorHandler`](../guides/errors-and-logging.md): a page for visitors, JSON for the API | Yes |
| Logging | Channels, such as daily files and Slack | [One file](../guides/errors-and-logging.md#the-log), `logs/logdata.log` | Partial: you rotate it yourself |
| Sites inside a site | Packages with their own routes and views | [System applications](../guides/system-applications.md) | Yes |

## Tools

| Feature | Laravel | Zion Light Web | Status |
|---|---|---|---|
| Command line | `php artisan` | [`php zlight`](../reference/cli.md): generators, schemas, data and a development server | Yes |
| Your own commands | `artisan make:command` | [`zlight create:command`](../guides/commands.md) | Yes |
| Interactive shell | Tinker | [`zlight shell`](../reference/cli.md#try-out-code), on PsySH | Yes |
| Looking at values | `dump()`, `dd()` | [`pp()`, `dd()`](../guides/errors-and-logging.md#look-at-a-value) | Yes: while you develop, since they come from a development package |
| Testing tools | Pest or PHPUnit, with helpers for requests and the database | [`zlight test`](../guides/testing.md): PHPUnit, with helpers for requests, the database and commands | Yes |
| Maintenance mode | `php artisan down` | [`maintenanceMode`](../guides/deployment.md#take-the-site-down-for-a-while) in `app/init.php` | Partial: API routes keep answering |
| Framework updates | `composer update` | Copy the framework's folders by hand | Gap: there is no updater |
| Ready-made packages | A large collection made for Laravel | Any Composer package, without ready-made wiring | Partial |

## In short

Of 57 features, 26 are a **yes** and seven are **not required**, because Zion Light Web compiles nothing and leaves the SQL to you. Twenty-three are **partial**: they work, with more code of your own. One is a **gap**: updating the framework.

## Which one to choose

Choose **Zion Light Web** for a site of pages, forms and a MySQL database, when you want to write the SQL yourself and see in one file what each address shows and who may open it.

Choose **Laravel** when the project needs another database system or live updates over WebSockets, or when the team already knows it.
