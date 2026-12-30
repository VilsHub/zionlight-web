# Project structure

Where everything goes, and what happens between a request and its page.

## The folders

| Path | What it holds |
|---|---|
| `display/` | Your pages: [layouts, sections](layouts-and-sections.md) and contents |
| `http/routes/pages.php` | The [list of pages](page-routing.md): address, contents, layout and guards |
| `http/handlers/api.php` | Your [API routes](api-routes.md) |
| `app/lib/classes/application/` | Your classes: `controllers/`, `models/`, `queries/`, `services/`, `middlewares/`, `commands/`, `jobs/`, `listeners/` |
| `app/lib/traits/application/` | Your traits |
| `config/app.php` | Paths, the app name, session length |
| `config/authorization.php` | Roles and permissions |
| `config/applications.php` | Mounted [system applications](system-applications.md) |
| `.env` | Settings that differ per machine: environment and database |
| `setup/` | `schemas/` (tables), `data/` (exported rows), `seeders/` (fake rows) |
| `tests/` | Your [tests](testing.md) |
| `mails/` | The messages of your [mail](mail.md), and their layout |
| `lang/` | The [texts](translations.md) of each language |
| `public/` | The only folder the web server may serve. `index.php` is the entry point, `assets/` holds styles, scripts and pictures |
| `logs/logdata.log` | Errors and warnings |
| `logs/mail/` | Messages that were not sent, because there is no mail server. Never put it under version control |
| `cache/` | The files of the [cache](cache.md). Never put it under version control |
| `zlight` | The command line tool |

The framework itself is in `app/init.php`, `app/lib/classes/system/`, `app/lib/traits/system/`, `app/lib/functions/system/`, `app/misc/` and `app/assets/templates/`. Leave those alone, so that you can replace them when you update. The one exception is the [page settings](configuration.md#page-settings) in `app/init.php`.

## The life of a page

```diagram
page-life.svg
The router finds the page's route, its guards let the visitor in, then its layout prints it. An address under /api takes the other path.
```

1. The web server sends every address that is not a file to `public/index.php`, which runs `app/init.php`.
2. Settings are loaded, the session starts, `.env` is read, and then the list of pages.
3. An address under `/api` goes to `http/handlers/api.php`. For every other one the router looks for a route. Without one, the 404 page is shown.
4. The page's guards run. Unless all of them say yes, the visitor gets the 403 page or is sent elsewhere.
5. The route's data function runs, if it has one.
6. The layout runs, and prints the title, the sections and the contents.

Output is held back until the request ends. A content file can therefore still show the 404 page, even after HTML was printed.

The database connects only when a model is first loaded, so pages that need no data never wait for it.

## Class names

- The generated names follow a pattern: `create:model Notes` makes `NotesModel`, `create:queriesBank Notes` makes `NotesQueries`, `create:service Mailer` makes `MailerService`, `create:command Report` makes `ReportCommand`, and `create:trait Slug` makes `SlugTrait`. Controllers and middlewares keep the name you give.
- Your classes have no namespace, so each name must be unique across the project.
- Where it is needed, the `create:` commands refresh Composer's class list. After adding, renaming or moving a class by hand, run `composer dump-autoload -o` yourself.
