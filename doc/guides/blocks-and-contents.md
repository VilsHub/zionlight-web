# Blocks and contents

A display block is a layout. It prints what a group of pages shares, and leaves a place for each page's own contents.

## The parts of a block

```
display/home/
  mainPublic.php            the block: the page's outer HTML
  fragments/                shared parts: head.php, header.php, footer.php
  contents/load/root/       the pages, one file each
  contents/xhr/             pieces of HTML for your scripts
  plugs/                    what single pages add to the layout
```

The block file ties them together:

```php
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php
      $app->getFragment("home", "head.php");
      $app->router->plugToSocket("publicLinks");
    ?>
  </head>
  <body>
    <?php $app->getFragment("home", "header.php"); ?>
    <?php $app->router->showContent; ?>
    <?php $app->getFragment("home", "footer.php"); ?>
  </body>
</html>
```

| Line | Prints |
|---|---|
| `$app->getFragment("home", "head.php")` | A fragment of a block. Each one is printed once per page, even if you ask twice |
| `$app->router->plugToSocket("publicLinks")` | The current page's [plugs](plug-and-socket.md) for that socket |
| `$app->router->showContent` | The page's contents. It is a property, so it has no brackets |

A block may use the fragments of another one, so two layouts can share a footer.

## Make a block

```bash
php zlight create:display Shop --title=Shop
```

This writes the whole folder, and its styles in `public/assets/css/blocks/shop/`. Add `--own-template` for an empty header and footer and one small stylesheet, ready for your own design.

Two steps connect it. The first is a route in `http/routes/content.php`:

```php
"/shop" => "/root",
```

The second is a condition in `http/handlers/web.php`, above the last `else`:

```php
}else if(Route::block("/shop", Request::$path)){

    $block   = $app->getDisplayBlock("shop", "shop.php");
    $baseDir = $app->getLoadBase("shop");
    $app->router->listen($block, $baseDir);

```

`/shop` now shows `display/shop/contents/load/root/index.php`, and `/shop/cart` shows `cart.php` beside it. The new folder's `nextStep.md` repeats these steps with the names filled in.

> [!TIP]
> Make a block when the outer HTML differs, such as a shop, an admin area or a print view. For a page that only needs one more stylesheet or script, use a plug.

## Data in a page

A content file is plain PHP with `$app` ready to use, so it can load what it shows:

```php
<?php $books = $app->loader->loadModel("books")->all(); ?>
<ul>
  <?php foreach($books as $book): ?>
    <li><?= htmlspecialchars($book["title"]) ?></li>
  <?php endforeach; ?>
</ul>
```

> [!WARNING]
> There is no template engine, so nothing is escaped for you. Print every value that came from a visitor or the database through `htmlspecialchars()`.

A variable you set in a content file is not visible in the block or in a fragment. When the layout needs a value too, load it in a plug: [sharing data](plug-and-socket.md#load-data-before-the-page) shows how.

## The page title

Every page of a block shares its `head.php`, title included. The better way to change it is a [plug](plug-and-socket.md#a-title-for-every-page), which puts the right title in the HTML itself. A shorter way, from any content file:

```php
<?php $app->setPageTitle("Our prices"); ?>
```

This prints a small script that changes the title in the browser, so search engines may miss it. Give it your own text only: the value is not escaped.

## Pieces for your scripts

Keep HTML that a script fetches in `contents/xhr/`, and answer it from an [API route](api-routes.md):

```php
Request::get("/api/shop/row", function(){
    global $app;
    header("Content-Type: text/html; charset=utf-8");
    include($app->config->displayDir."/shop/".$app->config->contentsFolder->xhr."/row.php");
});
```

Files in this folder have no address of their own.

## Styles and scripts

| Folder in `public/assets/` | For |
|---|---|
| `css/global/` | The whole site |
| `css/blocks/<block>/` | One block, linked from its `head.php` |
| `css/pages/<page>/` | One page, linked from a plug |

These are only habits of the sample site. Any file under `public/` is served at its own path.
