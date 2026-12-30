# Zion Light Web

A small PHP framework for websites, built on MRD (Model, Route, Display), an extension of MVC. Pages are plain HTML and PHP, and one file says what each address shows and who may see it. No template engine, no ORM.

For an API without pages, use [Zion Light API Server](https://github.com/VilsHub/zionlight-api-server).

## Installation

It needs PHP 8.0 or later and [Composer](https://getcomposer.org). A MySQL server and the `pdo_mysql` extension are only for projects that use a database.

```bash
composer create-project --prefer-dist vilshub/zionlight-web my-site dev-master
cd my-site
php zlight shine:@3000
```

Open `http://localhost:3000`.

## A page

1. Write its contents in `display/home/pages/city.php`:

   ```php
   <h1><?= htmlspecialchars($page->params["name"]) ?></h1>
   ```

2. Give it an address, under `routes` in `http/routes/pages.php`:

   ```php
   "city" => [
     "pattern" => "/city/;name:[a-z]+",
     "content" => "home/pages/city.php",
     "title"   => "City"
   ],
   ```

`/city/lagos` now shows the page inside the site's layout. An address that is not in the file is a 404.

To close a part of the site, give its address a guard under `groups`, in the same file:

```php
"/admin" => ["guard" => "Admin"]
```

`php zlight create:middleware Admin` creates the guard. It keeps every page under `/admin` closed, new ones included, until you write the check in its `handle()` method.

## Features

- One file that lists every page: its address, contents, layout, title and guards
- Layouts with sections that each page fills, in plain HTML and PHP
- Guards for one page or a whole part of the site. Only `true` opens a page
- API routes beside the pages, under `/api`
- Plain SQL schemas and queries: only SQL skills required
- Queries banks: all the queries of a model in one file
- Table data export and import, and seeders, from the command line
- A setup wizard for the database of a new or cloned project

Each is explained in [core features](doc/get-started/core-features.md). If you know Laravel, see [how the two compare](doc/get-started/zlight-web-and-laravel.md).

## Commands

Run them from the project's root folder.

| Command | Does |
|---|---|
| `php zlight` | Lists every command |
| `php zlight shine:@3000` | Serves the project on port 3000, for development only |
| `php zlight check:pages` | Lists every page with its guards, and names mistakes in `pages.php` |
| `php zlight create:display Shop` | Creates a layout with its sections, a page and styles |
| `php zlight create:controller Books` | Creates a controller. Also `create:model`, `create:service`, `create:middleware` and more |
| `php zlight initialize:db` | Sets up the database |

## Upgrading from 1.x

Version 2.0.0 replaced plug and socket with `http/routes/pages.php`, so a 1.x site needs changes. Follow the steps in the [changelog](changelog.md).

## Documentation

Read it at [docs.vilshub.net/zlw](https://docs.vilshub.net/zlw/), or in this repository under [doc](doc/README.md). To build a complete site step by step, start with the [notes site tutorial](doc/tutorials/notes-site.md).

## License

[MIT](LICENSE)

## Update the framework
```bash
composer update vilshub/zionlight-core
```
The framework is the package [vilshub/zionlight-core](https://github.com/VilsHub/zionlight-core). An update changes none of your own files.
