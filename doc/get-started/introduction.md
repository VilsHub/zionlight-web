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

- One file that lists every page, with values in addresses checked by regular expressions.
- Layouts and sections in plain PHP, and guards that keep a page closed unless they say yes.
- A command that checks the list and shows which pages are guarded.
- API routes with controllers beside the pages, for forms and scripts.
- Error pages for visitors and JSON errors for scripts, with details shown only while you develop.
- A validator whose rules mean the same as in vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/), so the browser and the server can agree on a form.
- Prepared statements, transactions, schemas in plain `.sql` files, data export and seeding.
- Generators for layouts, controllers, models and more.

## What it does not do

It has no template engine, no asset bundler and no queue, and it works with MySQL and compatible servers only. For a JSON API without pages, use [Zion Light API Server](https://docs.vilshub.net/zlas/), which shares the same core.

## Next

[Install it](installation.md), then make [your first page](first-page.md). To see every part working together, build the [notes site](../tutorials/notes-site.md).
