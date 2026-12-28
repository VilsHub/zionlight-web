# Project structure

Where everything goes, and what happens between a request and its page.

## The folders

| Path | What it holds |
|---|---|
| `display/` | Your pages, one folder per [display block](blocks-and-contents.md) |
| `http/routes/content.php` | The routes of your pages |
| `http/routes/socket.php` | Which [plug](plug-and-socket.md) goes into which socket |
| `http/handlers/web.php` | Chooses the display block for an address |
| `http/handlers/api.php` | Your [API routes](api-routes.md) |
| `app/lib/classes/application/` | Your classes: `controllers/`, `models/`, `queries/`, `services/`, `middlewares/` |
| `app/lib/traits/application/` | Your traits |
| `config/app.php` | Paths, the app name, session length |
| `config/authorization.php` | Roles and permissions |
| `config/applications.php` | Mounted [system applications](system-applications.md) |
| `.env` | Settings that differ per machine: environment and database |
| `setup/` | `schemas/` (tables), `data/` (exported rows), `seeders/` (fake rows) |
| `public/` | The only folder the web server may serve. `index.php` is the entry point, `assets/` holds styles, scripts and pictures |
| `logs/logdata.log` | Errors and warnings |
| `zlight` | The command line tool |

The framework itself is in `app/init.php`, `app/lib/classes/system/`, `app/lib/traits/system/`, `app/lib/functions/system/`, `app/misc/` and `app/assets/templates/`. Leave those alone, so that you can replace them when you update. The one exception is the [page settings](configuration.md#page-settings) in `app/init.php`.

## The life of a page

```diagram
page-life.svg
An address becomes a page in two choices: web.php picks the display block, the router picks the contents. An address under /api takes the other path.
```

1. The web server sends every address that is not a file to `public/index.php`, which runs `app/init.php`.
2. Settings and routes are loaded, the session starts, and `.env` is read.
3. An address under `/api` goes to `http/handlers/api.php`. Every other one goes on to `http/handlers/web.php`.
4. `web.php` chooses a display block, the layout for this part of the site.
5. The router finds the content file for the address. Without one, the 404 page is shown and the block does not run.
6. The block runs. It prints the shared parts, its sockets take in the page's plugs, and `showContent` prints the contents.

Output is held back until the request ends. A plug can therefore still redirect or send a status, even after HTML was printed.

The database connects only when a model is first loaded, so pages that need no data never wait for it.

## Class names

- The generated names follow a pattern: `create:model Notes` makes `NotesModel`, `create:queriesBank Notes` makes `NotesQueries`, `create:service Mailer` makes `MailerService`, and `create:trait Slug` makes `SlugTrait`. Controllers and middlewares keep the name you give.
- Your classes have no namespace, so each name must be unique across the project.
- The `create:` commands refresh Composer's class list. After adding, renaming or moving a class by hand, run `composer dump-autoload -o` yourself.
