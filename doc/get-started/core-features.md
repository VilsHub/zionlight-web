# Core features

What sets Zion Light Web apart, in short. Each part links to its guide.

## One file describes every page

`http/routes/pages.php` holds one entry per page: its address, contents, layout, title, guard, data and sections. Read the entry and you know the whole page. An address that is not in the file is a 404, so a file you forgot in the project never opens by itself.

```php
"book" => [
    "pattern" => "/books/;id:[0-9]+",
    "content" => "home/pages/book.php",
    "title"   => "Book"
]
```

A value in an address has a name, and an expression it must fit. `/books/12` opens this page with `$page->params["id"]`, and `/books/abc` is a 404. See [page routing](../guides/page-routing.md).

## Settings for a whole part of the site

A group gives its layout, title, guard and sections to every page under an address, including the pages you add later:

```php
"/admin" => ["layout" => "admin/layout.php", "guard" => "Admin"]
```

See [pages that share something](../guides/page-routing.md#pages-that-share-something).

## Guards that stay closed

A guard decides who may open a page. Only a clear `true` lets the visitor in:

| What happens | The visitor gets |
|---|---|
| The guard returns `true` | The page |
| It returns nothing, or anything else | 403 |
| Its class or method is missing, or a key such as `gaurd` is misspelled | An error, never the page |

A misspelled key can stop other pages too, until you fix it. [`check:pages`](#a-check-before-you-deploy) finds it before your visitors do.

A page can have several guards, and all of them must agree. See [sessions and access](../guides/sessions-and-access.md#pages-for-members).

## Layouts in plain PHP

There is no template language. A layout is an HTML page that prints the parts, and each page fills them:

```php
<body>
  <?php $page->section("header"); ?>
  <?php $page->content(); ?>
</body>
```

A page can replace a section, add to it or leave it empty, without touching the layout. See [layouts and sections](../guides/layouts-and-sections.md).

## Data before the page

A page can name a function that loads what it needs. It runs after the guards and before any HTML, so it can still set the title or answer 404. See [load data before the page](../guides/page-routing.md#load-data-before-the-page).

## Links that follow

Links use the name of a page, not its address:

```php
<a href="<?= htmlspecialchars($page->url("book", ["id" => 12])) ?>">Read it</a>
```

Change the pattern, and every link changes with it. See [links to a page](../guides/page-routing.md#links-to-a-page).

## A check before you deploy

```bash
php zlight check:pages
```

It lists every page with what guards it, and names missing files, guards and data methods. It ends with status 1 when it finds a problem, so a deploy script can stop there. See [check the file](../guides/page-routing.md#check-the-file).

## SQL you can see

There is no ORM. You write SQL with placeholders, and all the statements of a model sit in one file, its **queries bank**. Transactions and inserts of many rows are built in. See [database](../guides/database.md).

Tables are plain `.sql` files that you build from the terminal, where you can also export, import and make up rows. See [schemas and data](../guides/schemas-and-seeding.md).

## The same rules in the browser and on the server

The validator's rules match those of vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/), so a form is judged the same way on both sides. See [validation](../guides/validation.md).

## An API beside the pages

Addresses under `/api` go to controllers and answer in JSON, in the same project, for your forms and scripts. See [API routes](../guides/api-routes.md).

## Commands of your own

A cleanup or a report is a class with a name, a description and a `handle()` method. Run it with `php zlight`, by hand or from cron, and its exit status says whether it worked. See [your own commands](../guides/commands.md).

## Slow work done once

`Cache::remember()` keeps the result of a heavy query for as long as you say. It needs nothing installed. See [cache](../guides/cache.md).

## Tests that see what a visitor sees

`php zlight test` sends real requests to a private copy of the site, with a database of its own. See [testing](../guides/testing.md).

## Sites inside a site

A system application, such as an admin panel, brings its own pages, guards and API, and answers under its own name, such as `/desk`. See [system applications](../guides/system-applications.md).

## Next

[Install it](installation.md) and make [your first page](first-page.md).
