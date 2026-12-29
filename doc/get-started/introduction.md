# Introduction

Zion Light Web is a small PHP framework for websites. You write pages in plain HTML and PHP, and list them in one file that says what each address shows and who may see it. There is no template language to learn.

## What it looks like

Every page has an entry in `http/routes/pages.php`:

```php
"cart" => [
    "pattern"  => "/shop/cart",
    "content"  => "shop/pages/cart.php",
    "title"    => "Your cart",
    "guard"    => "Member",
    "sections" => ["links" => "shop/sections/cart-links.php"]
]
```

A layout prints the parts, and never asks which page it is showing:

```php
<head>
  <title><?= htmlspecialchars($page->title) ?></title>
  <?php $page->section("links"); ?>
</head>
<body><?php $page->content(); ?></body>
```

Read the entry and you know the whole page. What a part of the site shares, such as a layout or a sign-in check, is written once for a [group](../guides/page-routing.md#pages-that-share-something) of addresses.

## The model: model, route, display

| Part | Its job | Where it lives |
|---|---|---|
| Model | Runs queries and shapes the results | `app/lib/classes/application/models/` |
| Route | Matches an address to a page or to a handler | `http/` |
| Display | The pages: layouts, sections and contents | `display/` |

There is **no ORM**. You write SQL with placeholders, and every statement of a model sits in one file.

## What you get

- Pages, guards and layouts described in one file, with a command that checks it.
- API routes with controllers beside the pages, for forms and scripts.
- Prepared statements, transactions, schemas in plain `.sql` files, data export and seeding.
- A validator that agrees with the one in the browser.
- Error pages for visitors and JSON errors for scripts, with details shown only while you develop.
- Generators for layouts, controllers, models and more.

[Core features](core-features.md) shows the ones that set it apart.

## What it does not do

It has no template engine, no asset bundler and no queue, and it works with MySQL and compatible servers only. For a JSON API without pages, use [Zion Light API Server](https://docs.vilshub.net/zlas/), which shares the same core.

If you know Laravel, [Zion Light Web and Laravel](zlight-web-and-laravel.md) compares the two feature by feature.

## Next

[Install it](installation.md), then make [your first page](first-page.md). To see every part working together, build the [notes site](../tutorials/notes-site.md).
