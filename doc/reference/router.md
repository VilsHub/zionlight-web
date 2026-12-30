# Page and router

What `$page` and `$app->router` offer. The guides on [page routing](../guides/page-routing.md) and [layouts](../guides/layouts-and-sections.md) show them in use.

## The page

`$page` is ready in every layout, section and content file, and is passed to guards and data functions.

| Member | What it is |
|---|---|
| `$page->title` | The title. Change it in a data function. Escape it when you print it |
| `$page->name` | The route's name in `pages.php` |
| `$page->params` | The values in the address, by name |
| `$page->query` | The query string, an array |
| `$page->data` | What the route's data function returned, or an empty list |
| `$page->content()` | Prints the page's contents |
| `$page->section($name)` | Prints the files of a section |
| `$page->url($route, $values, $query)` | The address of a route, encoded |
| `$page->showError(404)` | Drops what was printed, shows the error page of that status and ends the request |

## The pages file

`http/routes/pages.php` returns a list with these keys. All of them are optional.

| Key | Holds |
|---|---|
| `routes` | Name => `pattern`, `content`, `layout`, `title`, `guard`, `data`, `sections` |
| `groups` | Start of an address => `layout`, `title`, `guard`, `sections` |
| `everyPage` | Section => file, for every page |
| `errors` | Status => file |

Any other key is an error.

### Guards

| Value | Runs |
|---|---|
| `"Member"` | The method `handle($page)` of the [middleware](../guides/sessions-and-access.md) `Member` |
| `"Member@admin"` | Its method `admin($page)` |
| `fn($page, $app) => ...` | The function |
| A list of these | Each one, in order |
| `false` | None. Also drops the guards of the groups before it |

Only `true` opens the page. Anything else, no answer included, shows the 403 page.

### Data

| Value | Runs |
|---|---|
| `"Books@show"` | The method `show($page)` of the [controller](../guides/controllers-and-services.md) `Books` |
| `fn($page, $app) => ...` | The function |

It returns a list, or nothing.

## The router

| Member | What it does |
|---|---|
| `$app->router->url($route, $values, $query)` | The same as `$page->url()`, for a controller |
| `$app->router->showError(404)` | The same as `$page->showError()`. An API request gets JSON |
| `$app->router->page` | The page being shown, or `null` in an API request |
| `$app->router->maintenanceMode` | Set in `config/app.php`: `true` closes every page |
| `$app->router->maintenanceURL` | Set there too: the address visitors are sent to |

## The order of a request

1. The route is found. Without one, the 404 page is shown.
2. The guards run, those of the groups first.
3. The data function runs.
4. The layout runs, and prints the sections and the contents.
