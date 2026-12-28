# Router and app

What `$app->router` and `$app` offer to a page. The guides on [page routing](../guides/page-routing.md), [blocks](../guides/blocks-and-contents.md) and [plug and socket](../guides/plug-and-socket.md) show it in use.

## In a block, page or plug

| Member | What it does |
|---|---|
| `$app->router->showContent` | Prints the page's contents. A property, without brackets |
| `$app->router->plugToSocket($name)` | Prints the page's plugs for that socket |
| `$app->router->plugToSocket($name, $application)` | The same for a [system application](../guides/system-applications.md) |
| `$app->router->data` | The values from the address, a list |
| `$app->router->params` | The query string, an array |
| `$app->router->validateData($allowed)` | Shows the 404 page unless every value is in the list |
| `$app->router->showError("404")` | Drops what was printed, shows the 404 page and ends the request |
| `$app->getFragment($block, $file)` | Prints a fragment, once per page |
| `$app->setPageTitle($text)` | Changes the title with a script. Not escaped |

> [!NOTE]
> Inside a content file there is also a variable `$router`. It holds `$app`, not the router, so write `$app->router` everywhere.

## In http/handlers/web.php

| Call | What it does |
|---|---|
| `Route::block($pattern, Request::$path)` | `true` when the first two segments fit |
| `$app->getDisplayBlock($block, $file)` | The path of a block file |
| `$app->getLoadBase($block)` | The path of its contents |
| `$app->router->listen($block, $base)` | Finds the contents, and runs the block when there are any |
| `$app->router->listen($block, $base, $routes)` | The same with other routes than `http/routes/content.php` |
| `$app->router->error()` | Shows the 404 page when nothing was found. Keep it as the last line |

## Settings

Set in `app/init.php`. [Configuration](../guides/configuration.md#page-settings) lists the defaults.

| Property | Type |
|---|---|
| `defaultBaseFile` | A file name, such as `index.php` |
| `error404File` | A path |
| `maintenanceMode` | `true` or `false` |
| `maintenanceURL` | An address, such as `/maintenance` |
| `maskExtension` | An ending, such as `.java` |
| `useWordSeperator` | `true` or `false` |
| `wordSeperator` | One character |
| `dynamicRoute` | `true` to use routes with values |

## How an address is matched

1. `/` opens the default file of the `/` route.
2. An address that is a route itself opens the file named after it, or the default file.
3. An address of one segment opens the file of that name in the folder of the `/` route.
4. A longer address is tried against the routes from top to bottom: one with values by its pattern, one without by taking the last segment as the file name.
5. When no file was found, the 404 page is shown.
