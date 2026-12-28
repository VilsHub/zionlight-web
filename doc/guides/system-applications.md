# System applications

A system application is a small site inside your site, such as an admin panel. It has its own pages, sockets and API routes, and answers every address that starts with its name.

## Mount one

This mounts an application named `desk`, kept in `app/data/vilshub/desk/`. In `config/applications.php`, before the `return` line:

```php
$systemApps->add("desk");
$systemApps->config("desk", "apiId", "api");
$systemApps->config("desk", "nameSpace", "vilshub/desk");
$systemApps->config("desk", "configInUse", "system");
$systemApps->config("desk", "routeFiles", [
    "socket"     => "/http/routes/socket.php",
    "content"    => "/http/routes/content.php",
    "webHandler" => "/http/handlers/web.php",
    "apiHandler" => "/http/handlers/api.php"
]);
$systemApps->config("desk", "displayMaps", [
    "displayDir"   => "display",
    "loadDirName"  => "contents/load",
    "xhrDirName"   => "contents/xhr",
    "plugsDir"     => "plugs",
    "fragmentsDir" => "fragments"
]);
```

| Setting | Meaning |
|---|---|
| The name in `add()` | The first segment of its addresses: `/desk` |
| `apiId` | The second segment of its API routes: `/desk/api/...` |
| `nameSpace` | Its folder |
| `configInUse` | Where that folder is: `system` for `app/data/`, `vendor` for a Composer package in `app/lib/vendor/` |
| `routeFiles` | Its route files, inside its folder |
| `displayMaps` | Its display folders. The last four are inside each block |

Set `nameSpace` and `configInUse` before the last two.

> [!NOTE]
> Its name wins over your own pages. With `desk` mounted, a page of yours at `/desk` is never reached.

## Its pages

The application chooses its own blocks and passes its own routes. `http/handlers/web.php` in its folder:

```php
<?php
$routes = require($systemApp->routeFiles->content);
$block  = $systemAppsHandler->getDisplayBlock("desk", "main", "main.php");
$base   = $systemAppsHandler->getLoadBase("desk", "main");

$app->router->listen($block, $base, $routes);
$app->router->error();
```

Its `http/routes/content.php` lists full addresses, and needs a `/` entry like your own:

```php
<?php
return array(
    "/"                      => "/root",
    "/desk"                  => "/root",
    "/desk/:user/{^[0-9]+$}" => "/root"
);
```

`/desk` opens `display/main/contents/load/root/index.php` in its folder, and `/desk/user/5` opens `user.php`.

## Its layout

In its blocks, `$systemAppsHandler` gives its own fragments, and `plugToSocket()` takes the application as a second argument. `display/main/main.php`:

```php
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php $systemAppsHandler->getFragment("desk", "main", "head.php"); ?>
    <?php $app->router->plugToSocket("links", $systemAppsHandler->desk); ?>
  </head>
  <body><?php $app->router->showContent; ?></body>
</html>
```

Its `http/routes/socket.php` works as [your own](plug-and-socket.md), with paths inside its folder:

```php
<?php
$plugs = dirname(__DIR__, 2)."/display/main/plugs/";
return array(
    "links" => ["user" => $plugs."userLinks.php"]
);
```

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
