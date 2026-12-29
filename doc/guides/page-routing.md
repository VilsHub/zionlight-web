# Page routing

Every page of the site is listed in one file, `http/routes/pages.php`. An entry says which address opens the page, what it shows and who may see it. An address that is not listed is a 404.

## A route

```php
"routes" => [
    "about" => [
        "pattern" => "/about-us",
        "content" => "home/pages/about.php",
        "title"   => "About us"
    ]
]
```

`about` is the route's name, for [making links](#links-to-a-page). File names are relative to the `display/` folder.

| Key | Needed | Meaning |
|---|---|---|
| `pattern` | Yes | The address, starting with `/` |
| `content` | Yes | The file with the page's own HTML |
| `layout` | | The file around it. `false` shows the content alone |
| `title` | | `$page->title`, for the layout to print |
| `guard` | | [Who may open it](sessions-and-access.md#pages-for-members) |
| `data` | | [What to load first](#load-data-before-the-page) |
| `sections` | | The page's own [sections](layouts-and-sections.md) of the layout |

A misspelled key stops the page with an error that names it, so a `gaurd` never leaves a page open. It can stop other pages of the site too, so [check the file](#check-the-file) before you deploy.

## Values in an address

A segment that starts with `;` takes a value:

```php
"product" => [
    "pattern" => "/shop/;category/;id:[0-9]+",
    "content" => "shop/pages/product.php"
]
```

`/shop/shoes/12` opens it, and the page reads the values by name:

```php
<?php $id = $page->params["id"]; ?>
<p>In <?= htmlspecialchars($page->params["category"]) ?></p>
```

| Segment | Takes |
|---|---|
| `;name` | Any value |
| `;id:[0-9]+` | Digits only |
| `;size:small\|medium\|large` | One of these |
| `;slug:[a-z0-9-]+` | Small letters, digits and hyphens |

- The **whole** value has to fit the expression: `[0-9]+` does not take `12a`.
- An expression cannot contain `/`, since that ends the segment.
- The number of segments has to be the same. `/shop/shoes` does not open the page above.

> [!WARNING]
> Values arrive decoded and exactly as the visitor wrote them. Print them through `htmlspecialchars()`.

## Which route wins

1. An address written out in full, such as `/shop/new`.
2. Then the patterns with values, from top to bottom.

So `/shop/new` is safe from `/shop/;name`, wherever you write it. Between two patterns with values, put the more exact one first.

Letter case counts, so `/About` is not `/about`. A slash at the end makes no difference.

## Pages that share something

Repeat nothing: a **group** gives its settings to every page whose address starts with it.

```php
"groups" => [
    "/"      => ["layout" => "home/layout.php", "title" => "My shop"],
    "/admin" => ["layout" => "admin/layout.php", "guard" => "Admin"]
],
```

`/admin`, `/admin/users` and any page you add under `/admin` later get the admin layout and its guard. A group can hold `layout`, `title`, `guard` and `sections`.

When several groups fit, they all count, from the shortest address to the longest, and the route itself comes last:

| Key | How they combine |
|---|---|
| `layout`, `title` | The last one is used |
| `sections` | Put together. The last one wins for the same name |
| `guard` | **All** of them must agree. `false` drops the ones before it |

> [!NOTE]
> A group goes by the address, not by where the route is written. No page under `/admin` can miss its guard, not even one opened by a pattern such as `/;area/;page`.

> [!WARNING]
> `/admin%20/users` is not under `/admin`, since `"admin "` is another value. A database may still take the two for the same: MySQL usually ignores spaces at the end and accents. So where a value could stand in for a guarded address, give it an expression, such as `;area:[a-z]+`.

## Load data before the page

A `data` function runs after the guards and before the layout, so it can still change the title or answer 404:

```php
"book" => [
    "pattern" => "/books/;id:[0-9]+",
    "content" => "home/pages/book.php",
    "data"    => "Books@show"
]
```

It names a method of a [controller](controllers-and-services.md), which gets the page:

```php
public function show($page){
    $book = $this->loader->loadModel("books")->find($page->params["id"]);
    if($book === null) $page->showError(404);

    $page->title = $book["title"];
    return ["book" => $book];
}
```

The list it returns is `$page->data`, in the layout, the sections and the content alike:

```php
<h1><?= htmlspecialchars($page->data["book"]["title"]) ?></h1>
```

`showError()` ends the request. A short function can stand in the file itself:

```php
"data" => fn($page, $app) => ["books" => $app->loader->loadModel("books")->all()]
```

## Links to a page

Write an address once, in its pattern, and let the name make the links:

```php
<a href="<?= htmlspecialchars($page->url("book", ["id" => 5])) ?>">Read it</a>
```

That gives `/books/5`. When you change the pattern, every link follows. A third list becomes the query string: `$page->url("shop", [], ["sort" => "price"])`. In a controller, ask the router:

```php
global $app;
redirect($app->router->url("book", ["id" => $id]));
```

A value that is missing or does not fit the pattern is an error, so a broken link shows up while you develop.

## The query string

It plays no part in finding the page. `/shop?sort=price` opens `/shop`, and the values are in `$page->query`:

```php
<?php $sort = $page->query["sort"] ?? "name"; ?>
```

These come straight from the visitor too, and can be a list where you wanted text.

## Error pages

```php
"errors" => [
    403 => "error/403.php",
    404 => "error/404.php"
],
```

Each file is a whole page of its own, shown without a layout.

## Check the file

```bash
php zlight check:pages
```

It lists every page with its guards, and names each file, guard or data method that does not exist, each expression that is not valid and each route that another one hides. The pages of mounted [system applications](system-applications.md) are checked too. Run it before you deploy. When it finds a problem it ends with status 1, so a script can stop there.

> [!NOTE]
> Pages answer every method. A form that sends `POST` to a page address just opens the page, so send forms to an [API route](forms.md).
