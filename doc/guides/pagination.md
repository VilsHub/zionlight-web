# Pagination

Show a long list one page at a time. `Paginator` reads the rows of one page, counts the rest, and gives you what you need to reach the others.

## Read one page

Write the query with its `ORDER BY`, without a `LIMIT` and without a semicolon:

```php
class BooksQueries
{
    public static function since(){
        return "SELECT `id`, `title` FROM `books` WHERE `year` >= ? ORDER BY `title`, `id`";
    }
}
```

In the [model](database.md), hand it to the paginator with its values and the number of rows on a page:

```php
public function since($year){
    return Paginator::read($this->db, $this->queries::since(), [$year], 20);
}
```

The page comes from the address, `?page=3`. Anything that is not a page number gives the first page.

> [!IMPORTANT]
> Order by something that is never the same for two rows, or end with the `id` as above. Otherwise the database may show a row on two pages and leave out another.

## What you get

| Property | Holds |
|---|---|
| `$books->rows` | The rows of this page, an empty list when there are none |
| `$books->total` | The number of rows on all pages |
| `$books->page` | The page asked for |
| `$books->pages` | The number of pages, at least 1 |
| `$books->perPage` | The number of rows on a page |

## Show it

Let the [route's data](page-routing.md) hold the list:

```php
"data" => fn($page, $app) => ["books" => $app->loader->loadModel("books")->since(1950)]
```

Then print it in the page:

```php
<?php $books = $page->data["books"] ?>
<ul>
    <?php foreach($books->rows as $book): ?>
        <li><?= htmlspecialchars($book["title"]) ?></li>
    <?php endforeach ?>
</ul>
<?= $books->links() ?>
```

`links()` prints the first page, the last one and those around the present one, with "Previous" and "Next". It keeps the rest of the address, such as `?q=dune`, and prints nothing when there is only one page. For other words: `$books->links("Back", "More")`.

The links have no style yet. This is a start:

```css
.pages a, .pages span { padding: .4em .7em; }
.pages [aria-current] { font-weight: bold; }
```

For links of your own, `$books->url(3)` gives the address of page 3. Print it with `htmlspecialchars()`.

## In an API

`json_encode($books)` gives `data`, `page`, `pages`, `perPage` and `total`.

## Two lists on one page

Give the second list a name of its own in the address:

```php
$books   = Paginator::read($db, "SELECT * FROM `books` ORDER BY `id`");
$authors = Paginator::read($db, "SELECT * FROM `authors` ORDER BY `id`", name: "authors");
```

The authors then follow `?authors=2`.

## When the count fails

The rows are counted by wrapping your query. That fails with "Duplicate column name" when two columns of a join have the same name. Give one another name, as in ``SELECT `books`.`id`, `authors`.`id` AS `author_id` ``, or count in your own way. That query takes the same values and gives one row with one number:

```php
$books = Paginator::read($db, $sql, $values, 20, "SELECT COUNT(*) FROM `books` WHERE `year` >= ?");
```

## Good to know

- Each call runs two queries, one for the count and one for the rows.
- A page far into a very long list is slow, because the database reads past every row before it.
