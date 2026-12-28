# Errors and logging

A page answers an error with an HTML page, and an API route answers it in JSON, both with the right status. You decide the message of the ones you expect; the framework handles the rest.

## Unknown addresses

An address without a page shows `display/error/404.php` with status 404. Edit that file to match your site. `errors` in `http/routes/pages.php` says which file belongs to which status:

```php
"errors" => [
    403 => "error/403.php",
    404 => "error/404.php"
],
```

To answer 404 from a page, for example when a record does not exist:

```php
$page->showError(404);
```

It drops what the page has printed so far, shows the same file and ends the request. A status without a file gets a plain error page.

A page whose [guard](sessions-and-access.md) says no shows the file of 403.

## Your own errors

```php
ErrorHandler::respond(409, "That title is taken", 1002);
return;
```

For an API request it sends JSON:

```json
{"error":"That title is taken","code":1002}
```

For a page it sends a plain error page with the status and the message.

| Argument | Meaning |
|---|---|
| Status | The HTTP status |
| Message | Text for the visitor |
| Code | Optional. Your own number for this error, the status when left out |

It replaces anything already printed. It does **not** end your method, so `return` after it.

Give each kind of error its own code and keep a list of them. A client can then act on the number, while you stay free to reword the message.

## Errors you did not expect

An uncaught exception, a failed query or a fatal error answers status 500. What the client sees depends on `ENVIRONMENT` in `.env`:

| Environment | The answer |
|---|---|
| `production`, or anything else | "Internal server error" and nothing more |
| `development`, `testing` | The message, the file, the line and the trace |

> [!WARNING]
> Set `ENVIRONMENT = production` on every server others can reach. The details name your files and tables.

A PHP warning, such as an undefined variable, does not stop the request. In `development` and `testing` it is printed in the page. In an API answer, and in `production`, it goes to the log only.

An error raised before `.env` is read, such as a mistake in `config/app.php`, never shows its details. Read the log.

A mistake in the outer parts of `http/routes/pages.php` (`everyPage`, `groups` or `errors`) stops the API routes too, since the file is read on every request. `php zlight check:pages` finds it first.

## The log

Errors go to `logs/logdata.log`, in every environment:

```bash
tail -f logs/logdata.log
```

Write your own lines with PHP's `error_log("message")`. Function arguments are left out of traces, so passwords do not end up there. The file is never emptied, so rotate it on a live server.

## Look at a value

While you develop, `pp($value)` prints a value in detail and goes on, and `dd($value)` prints it and stops. They come from a development package and fail after `composer install --no-dev`, so take them out before you deploy.

## Send a file or a stream

Output is held in memory until the request ends, which is how an error can replace a half-written answer. For a large file, switch that off first:

```php
Request::get("/api/report", function(){
    while(ob_get_level()) ob_end_clean();
    header("Content-Type: text/csv");
    readfile(dirname(__DIR__, 2)."/reports/latest.csv");
});
```
