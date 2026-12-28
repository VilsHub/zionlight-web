# Your first page

Add a page, give it its own stylesheet, then make a page that takes a value from the address.

## 1. A page

Create `display/home/pages/about.php`:

```php
<h1>About us</h1>
<p>We have been open since <?= date("Y") - 5 ?>.</p>
```

Then list it in `http/routes/pages.php`, inside `routes`:

```php
"about" => [
    "pattern" => "/about",
    "content" => "home/pages/about.php",
    "title"   => "About us"
],
```

Open `http://localhost:3000/about`. The page is there, with its title in the browser's tab and the site's header and footer around it. Those come from the layout, `display/home/layout.php`, which the group `"/"` in the same file gives to every page.

## 2. Its own stylesheet

The layout has a section named `links` in its `<head>`. Create a file for it, `display/home/sections/about-links.php`:

```php
<link rel="stylesheet" href="/assets/css/pages/about.css">
```

And name it in the page's entry:

```php
"about" => [
    "pattern"  => "/about",
    "content"  => "home/pages/about.php",
    "title"    => "About us",
    "sections" => ["links" => "home/sections/about-links.php"]
],
```

View the source of `/about`: the link is in the head. On `/login` it is not.

Put the styles themselves in `public/assets/css/pages/about.css`. Everything in `public/` is served as it is.

## 3. A page with a value

A segment that starts with `;` takes a value. Add a route:

```php
"city" => [
    "pattern" => "/city/;name:[a-z]+",
    "content" => "home/pages/city.php",
    "title"   => "Welcome"
],
```

`name` is what the value is called, and `[a-z]+` is what it may look like. Create `display/home/pages/city.php`:

```php
<h1>Welcome to <?= htmlspecialchars(ucfirst($page->params["name"])) ?></h1>
```

`/city/lagos` greets Lagos. `/city/123` does not fit, so it is a 404.

## 4. Check your work

```bash
php zlight check:pages
```

It lists every page and points out a file name that is wrong.

## Next

- [Page routing](../guides/page-routing.md) covers everything a route can say.
- [Layouts and sections](../guides/layouts-and-sections.md) covers what you did in step 2.
- The [notes site](../tutorials/notes-site.md) builds a complete site with a database and a form.
