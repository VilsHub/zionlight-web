# Plug and socket

A layout is shared, but pages differ: one needs a chart script, another must be hidden from guests. Plug and socket lets each page add its own pieces to the layout, while the layout stays free of conditions.

```diagram
plug-socket.svg
The same block, two addresses. The socket stays the same, and the address decides which plug goes into it.
```

- A **socket** is a named place in the layout.
- A **plug** is a small PHP file.
- `http/routes/socket.php` says which plug fits which socket, and on which pages.

## 1. Put a socket in the layout

```php
<?php $app->router->plugToSocket("publicLinks"); ?>
```

It works anywhere: in a block, a fragment, a content file, even before the `<!DOCTYPE>`. When the current page has nothing for that socket, nothing is printed.

## 2. Write the plug

By habit it lives in the block's `plugs/` folder. `display/home/plugs/cartLinks.php`:

```php
<link rel="stylesheet" href="/assets/css/pages/cart.css">
<script defer src="/assets/js/cart.js"></script>
```

A plug is ordinary PHP, with `$app` ready to use.

## 3. Connect them

In `http/routes/socket.php`, each socket lists its plugs by page:

```php
<?php
return array(
    "publicLinks" => [
        "/"    => $config->displayDir."/home/".$config->plugsDir."/indexLinks.php",
        "cart" => $config->displayDir."/home/".$config->plugsDir."/cartLinks.php"
    ]
);
```

## Page keys

| Key | Fits |
|---|---|
| `"/"` | The front page only, at `/` or `/index` |
| `"cart"` | Every address with `cart` as one of its segments: `/cart`, `/shop/cart`, `/cart/5` |
| `"shop\|cart"` | An address with both segments, `shop` somewhere before `cart` |
| `"*"` | Every page that uses the socket |

The rules behind them:

1. The `*` plug goes in first, if there is one.
2. Then the other keys are tried from top to bottom, and **only the first that fits** goes in.

So a page gets at most two plugs per socket: the common one and its own. Put the more exact key first:

```php
"pageHead" => [
    "shop|cart" => $plugs."shopCart.php",
    "shop"      => $plugs."shop.php"
]
```

The other way round, `shop` would also catch `/shop/cart`, and the second key would never be reached.

> [!NOTE]
> Hyphens and letter case make no difference: `"about-us"` and `"aboutus"` both fit `/about-us`. So a key fits every address that opens the page. This holds for values in the address too. The query string is ignored.

When a page needs two extra files, let one plug print both, or give the layout two sockets.

## What to use it for

### A title for every page

Leave the `<title>` out of `head.php` and add a socket for it:

```php
"pageTitle" => [
    "/"     => $plugs."titles/home.php",
    "about" => $plugs."titles/about.php"
]
```

```php
<title>About us | My site</title>
```

### Keep a page private

Put a socket on the very first line of the block:

```php
<?php $app->router->plugToSocket("pageGuard"); ?>
<!DOCTYPE html>
```

```php
"pageGuard" => [
    "account" => $plugs."membersOnly.php"
]
```

`membersOnly.php` sends guests away before anything is shown:

```php
<?php if(!Session::exist("user_id")) redirectAndExit("/login");
```

> [!WARNING]
> Use `redirectAndExit()`, not `redirect()`. A plain redirect lets the rest of the page run, and its contents are sent along with the redirect.

To protect a whole block, use the key `"*"`. [Sessions and access](sessions-and-access.md) goes further.

### Load data before the page

A plug at the top can load what both the layout and the contents need. Share it with `global`:

```php
<?php
global $book;
$book = $app->loader->loadModel("books")->find($app->router->data[0] ?? 0);
if($book === null) $app->router->showError("404");
```

The title plug can then use it:

```php
<?php global $book; ?>
<title><?= htmlspecialchars($book["title"]) ?></title>
```

So can the content file, after the same `global $book;` line.

## When nothing shows up

| You see | Look at |
|---|---|
| A warning that the socket is not defined | The name in `plugToSocket()` and the one in `socket.php` differ |
| A 500 error about a file for auto inclusion | The plug's path in `socket.php` is wrong |
| Nothing | The key does not match a segment of the address, or an earlier key already fitted |
| The plug on too many pages | The segment also occurs in other addresses. Use an `a\|b` key |

An unknown address shows the 404 page without running the block, so no plug runs there either.

## Sockets in a mounted application

A [system application](system-applications.md) has its own socket file. Name the application as the second argument:

```php
$app->router->plugToSocket("links", $systemAppsHandler->desk);
```
