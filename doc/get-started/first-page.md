# Your first page

Add a page, give it its own stylesheet through a socket, then make a page that takes a value from the address.

## 1. A page

Create `display/home/contents/load/root/about.php`:

```php
<h1>About us</h1>
<p>We have been open since <?= date("Y") - 5 ?>.</p>
```

Open `http://localhost:3000/about`. The page is there, with the site's header and footer around it. You added no route: an address of one segment opens the file of that name.

A file like this is a page's **contents**. The layout around it is a **display block**, here `display/home/mainPublic.php`.

## 2. Its own stylesheet

The layout already has a socket named `publicLinks` in its `<head>`. Create the plug, `display/home/plugs/aboutLinks.php`:

```php
<link rel="stylesheet" href="/assets/css/pages/about.css">
```

Then connect it in `http/routes/socket.php`, inside `publicLinks`:

```php
"publicLinks" => [
    "/"     => $config->displayDir."/home/".$config->plugsDir."/indexLinks.php",
    "about" => $config->displayDir."/home/".$config->plugsDir."/aboutLinks.php",
],
```

View the source of `/about`: the link is in the head. On `/login` it is not.

Put the styles themselves in `public/assets/css/pages/about.css`. Everything in `public/` is served as it is.

## 3. A page with a value

A page with more than one segment needs a route. Add one to the array in `http/routes/content.php`:

```php
"/:city/{^[a-z]+$}" => "/root",
```

Two marks matter here:

- `{^[a-z]+$}` is a value, checked by a regular expression.
- `:` marks the segment that names the content file, so this route opens `city.php`.

Create `display/home/contents/load/root/city.php`:

```php
<?php $city = $app->router->data[0] ?? "nowhere"; ?>
<h1>Welcome to <?= ucfirst($city) ?></h1>
```

`/city/lagos` greets Lagos. `/city/123` does not match, so it is a 404.

> [!IMPORTANT]
> Without the `:` the route opens `index.php` instead, and no error tells you why.

## Next

- [Page routing](../guides/page-routing.md) covers how an address finds its page.
- [Plug and socket](../guides/plug-and-socket.md) covers what you did in step 2.
- The [notes site](../tutorials/notes-site.md) builds a complete site with a database and a form.
