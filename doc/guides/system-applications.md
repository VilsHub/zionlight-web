# System applications

A system application is a small site inside your site, such as an admin panel. It has its own pages and API routes, and answers every address that starts with its name.

## Mount one

This mounts an application named `desk`, kept in `app/data/vilshub/desk/`. In `config/applications.php`, before the `return` line:

```php
$systemApps->add("desk");
$systemApps->config("desk", "apiId", "api");
$systemApps->config("desk", "nameSpace", "vilshub/desk");
$systemApps->config("desk", "configInUse", "system");
$systemApps->config("desk", "routeFiles", [
    "pages"      => "/http/routes/pages.php",
    "apiHandler" => "/http/handlers/api.php"
]);
$systemApps->config("desk", "displayDir", "display");
```

| Setting | Meaning |
|---|---|
| The name in `add()` | The first segment of its addresses: `/desk` |
| `apiId` | The second segment of its API routes: `/desk/api/...` |
| `nameSpace` | Its folder |
| `configInUse` | Where that folder is: `system` for `app/data/`, `vendor` for a Composer package in `app/lib/vendor/` |
| `routeFiles` | Its list of pages and its API routes, inside its folder |
| `displayDir` | Its display folder, inside its folder |

Set `nameSpace` and `configInUse` before the last two.

> [!NOTE]
> Its name wins over your own pages. With `desk` mounted, a page of yours at `/desk` is never reached.

## Its pages

`http/routes/pages.php` in its folder works as [your own](page-routing.md). Patterns and groups are full addresses, and files are relative to its display folder:

```php
<?php
return [
    "groups" => [
        "/desk" => ["layout" => "main/layout.php", "title" => "Desk", "guard" => "Admin"]
    ],
    "routes" => [
        "deskHome" => ["pattern" => "/desk", "content" => "main/pages/index.php"],
        "deskUser" => ["pattern" => "/desk/user/;id:[0-9]+", "content" => "main/pages/user.php"]
    ]
];
```

`/desk` opens `display/main/pages/index.php` in its folder.

- Your own groups and `everyPage` do not reach its pages, so give it guards of its own.
- An error status it has no file for shows the error page of your site.
- Its files also have `$systemApp`, the settings it was mounted with.

## Its API routes

`http/handlers/api.php` in its folder holds [routes](api-routes.md) with the full address:

```php
<?php
use vilshub\http\Request;

Request::get("/desk/api/status", function(){
    echo json_encode(["ok" => true]);
});
```

Its classes are not in your project's class list. Load them yourself, or ship the application as a Composer package with its own `autoload`.

## Check the pages

`php zlight check:pages` checks the pages of each application after those of the site. It finds the classes named in `data` through Composer, so run `composer dump-autoload -o` first. A class that only the application loads by itself is reported as missing, though its page works.
