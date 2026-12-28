# Introduction

Zion Light Web is a small PHP framework for websites. You write pages in plain HTML and PHP; it picks the page for each address, puts the shared layout around it, and lets every page plug its own pieces into that layout. There is no template language to learn.

## What it looks like

A layout has named openings, called **sockets**:

```php
<head>
  <title>My shop</title>
  <?php $app->router->plugToSocket("pageLinks"); ?>
</head>
```

One file says what each page puts in them, its **plugs**:

```php
"pageLinks" => [
    "cart"  => $config->displayDir."/home/plugs/cartLinks.php",
    "login" => $config->displayDir."/home/plugs/loginLinks.php"
]
```

`/cart` gets the cart's stylesheet, `/login` gets the login form's, and every other page gets neither. The layout never asks which page it is showing. [Plug and socket](../guides/plug-and-socket.md) explains it in full.

## The model: model, route, display

| Part | Its job | Where it lives |
|---|---|---|
| Model | Runs queries and shapes the results | `app/lib/classes/application/models/` |
| Route | Matches an address to a page or to a handler | `http/` |
| Display | The pages: layouts, contents and plugs | `display/` |

There is **no ORM**. You write SQL with placeholders, and every statement of a model sits in one file.

## What you get

- Pages found by file name, and routes with parameters checked by regular expressions.
- Layouts, fragments and per-page plugs in plain PHP.
- API routes with controllers beside the pages, for forms and scripts.
- Error pages for visitors and JSON errors for scripts, with details shown only while you develop.
- A validator whose rules mean the same as in vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/), so the browser and the server can agree on a form.
- Prepared statements, transactions, schemas in plain `.sql` files, data export and seeding.
- Generators for layouts, controllers, models and more.

## What it does not do

It has no template engine, no asset bundler and no queue, and it works with MySQL and compatible servers only. For a JSON API without pages, use [Zion Light API Server](https://docs.vilshub.net/zlas/), which shares the same core.

## Next

[Install it](installation.md), then make [your first page](first-page.md). To see every part working together, build the [notes site](../tutorials/notes-site.md).
