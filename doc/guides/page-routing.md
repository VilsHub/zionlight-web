# Page routing

An address becomes a page in two steps: a display block is chosen, then a content file inside it. Many pages need no route at all.

## Pages without a route

An address of one segment opens the file of that name in the block's `contents/load/root/` folder:

| Address | File |
|---|---|
| `/` | `index.php` |
| `/login` | `login.php` |
| `/about-us` | `aboutus.php` |

The hyphen is left out, so addresses can be easy to read while file names stay plain. Letter case counts on Linux but not on Windows, and a slash at the end makes no difference. An address without a file is a 404.

## Routes

A longer address needs a route in `http/routes/content.php`. Each entry maps a pattern to a base folder under `contents/load/`:

```php
return array(
    "/"                      => "/root",
    "/error"                 => "/root",
    "/maintenance"           => "/root",
    "/blog"                  => "/blog",
    "/shop/:item/{^[0-9]+$}" => "/shop"
);
```

The `/` entry must always be there, and every block needs the folder it names.

### A group of pages

`"/blog" => "/blog"` gives a part of the site its own folder:

| Address | File in `contents/load/blog/` |
|---|---|
| `/blog` | `blog.php`, or `index.php` when there is none |
| `/blog/about` | `about.php` |
| `/blog/nothing` | None, so a 404 |

### Pages with values

A segment in braces takes a value:

```php
"/shop/:item/{^[0-9]+$}" => "/shop"
```

`/shop/item/5` opens `contents/load/shop/item.php`. The `:` marks the segment that names the file.

> [!WARNING]
> Forget the `:` and the route opens `index.php` of its folder instead. Nothing reports it: you just see the wrong page.

Read the values in order from `$app->router->data`:

```php
<?php $id = $app->router->data[0] ?? null; ?>
```

| Pattern | Matches |
|---|---|
| `{^[0-9]+$}` | Digits only |
| `{^[a-z-]+$}` | Small letters and hyphens |
| `{slug}` | Any value. A plain name is only a label |

- Start the expression with `^` and end it with `$`. Without them it only has to match somewhere: `{[0-9]+}` accepts `abc1`.
- An expression cannot contain `/`.
- Values arrive as they are in the address, still encoded, with HTML characters escaped. Use `rawurldecode()` on one that may hold spaces or accents, then escape it again when you print it.

### One segment more, one less

A route with values is forgiving about length, which can surprise you:

- `/shop/item/5/reviews` also opens `item.php`, with `["5", "reviews"]` as the values.
- `/shop/item`, without the value, opens it too when `/shop` has a route of its own. The same goes for a route like `"/:city/{^[a-z]+$}"` and the address `/city`. There are no values then.

So check that a value is there before you use it, as `?? null` does above. To accept only certain values:

```php
<?php $app->router->validateData(["small", "medium", "large"]); ?>
```

Every value has to be in the list, or the visitor gets the 404 page.

## The query string

It plays no part in finding the page. `/shop?sort=price` opens `/shop`, and the values are in `params`:

```php
<?php $sort = $app->router->params["sort"] ?? "name"; ?>
```

These come straight from the visitor, so escape them when you print them, and expect a list where you wanted text.

## Choosing the block

`http/handlers/web.php` is a plain chain of conditions. The first one that fits decides the layout:

```php
}else if(Route::block("/shop", Request::$path)){

    $block   = $app->getDisplayBlock("shop", "shop.php");
    $baseDir = $app->getLoadBase("shop");
    $app->router->listen($block, $baseDir);

}else{//any other route
```

`Route::block()` compares the first two segments of the address with the pattern, so `/shop`, `/shop/cart` and `/shop/item/5` all use the shop block. The last `else` catches the rest of the site.

The content files are then looked up inside that block's own folder. [Blocks and contents](blocks-and-contents.md) shows how to make one.

> [!NOTE]
> Pages answer every method. A form that sends `POST` to a page address just opens the page, so send forms to an [API route](forms.md).
