# Layouts and sections

A layout is the HTML that a group of pages shares. It leaves openings, called sections, and the [route](page-routing.md) of each page says what goes into them.

## A layout

`display/home/layout.php`:

```php
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php $page->section("head"); ?>
    <?php $page->section("links"); ?>
  </head>
  <body>
    <?php $page->section("header"); ?>
    <main><?php $page->content(); ?></main>
    <?php $page->section("footer"); ?>
  </body>
</html>
```

| Line | Prints |
|---|---|
| `$page->section("header")` | The file, or files, this page has for that section |
| `$page->content()` | The page's own contents |

The layout never asks which page it is showing.

The title is printed in the `head` section, `display/home/sections/head.php`, which every page shares:

```php
<title><?= htmlspecialchars($page->title) ?></title>
```

## Fill the sections

A section is a small file of HTML and PHP. Three places can name it, and the most exact one wins:

```php
"everyPage" => [
    "header" => "home/sections/header.php",
    "footer" => "home/sections/footer.php",
    "links"  => false
],
"groups" => [
    "/shop" => ["sections" => ["header" => "shop/sections/header.php"]]
],
"routes" => [
    "cart" => [
        "pattern"  => "/shop/cart",
        "content"  => "shop/pages/cart.php",
        "sections" => ["links" => "shop/sections/cart-links.php"]
    ]
]
```

`/shop/cart` gets the shop's header, the common footer and its own links. Every other page has nothing for `links`.

| Value | Prints |
|---|---|
| `"home/sections/header.php"` | That file |
| `["a.php", "b.php"]` | Both, in this order |
| `false` | Nothing. Use it to empty a section for one page |

A file is written with its extension, such as `header.php`.

`everyPage` holds sections only. For a layout, title or guard on every page, use the [group](page-routing.md#pages-that-share-something) `"/"`. A section cannot have the name of a route's key, such as `guard` or `content`.

> [!TIP]
> A page's own value replaces the common one, it does not add to it. When a page should add something, give the layout two sections, as `head` and `links` above.

A name that is nowhere in `pages.php` writes a warning to the log, since it is probably a spelling mistake. Give an optional section `false` in `everyPage`, like `links`.

## What a file can use

Layouts, sections and contents are plain PHP with two variables ready:

| Variable | What it is |
|---|---|
| `$page` | [The page](../reference/router.md#the-page): `title`, `data`, `params`, `query` and `name` |
| `$app` | The [app](../reference/helpers.md#the-app-object): `loader`, `config` and `router` |

```php
<ul>
  <?php foreach($page->data["books"] as $book): ?>
    <li><?= htmlspecialchars($book["title"]) ?></li>
  <?php endforeach; ?>
</ul>
```

> [!WARNING]
> There is no template engine, so nothing is escaped for you. Print every value that came from a visitor or the database through `htmlspecialchars()`, the title included.

A variable you set in one file does not exist in the next. For a value that several of them need, use the route's [data](page-routing.md#load-data-before-the-page).

## Make a new layout

```bash
php zlight create:display Shop --title=Shop
```

This writes `display/shop/` and its styles in `public/assets/css/blocks/shop/`:

```
display/shop/
  layout.php
  pages/index.php
  sections/head.php, header.php, footer.php
  nextStep.md
```

`nextStep.md` holds the lines to add to `pages.php`, with the names filled in. Add `--own-template` for an empty header and footer and one small stylesheet, ready for your own design.

The folders are only a habit. A route may name any file under `display/`, so two layouts can share a footer.

## Pieces for your scripts

A script can fetch a piece of HTML from an [API route](api-routes.md):

```php
Request::get("/api/shop/row", function(){
    global $app;
    header("Content-Type: text/html; charset=utf-8");
    include($app->config->displayDir."/shop/sections/row.php");
});
```

There is no page here, so the file has `$app` but no `$page`. Files under `display/` have no address of their own.

## Styles and scripts

| Folder in `public/assets/` | For |
|---|---|
| `css/global/` | The whole site |
| `css/blocks/<display>/` | One layout, linked from its `head.php` |
| `css/pages/<page>/` | One page, linked from a section of its own |

These are only habits of the sample site. Any file under `public/` is served at its own path.
