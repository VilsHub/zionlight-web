# Version 1.4.0

## Added
- JSON error responses for API requests, `{"error", "code"}`: 404 for an unknown route, 500 for an error. A page request gets an error page with the same status. Details are shown only when `ENVIRONMENT` is `development` or `testing`
- `ErrorHandler::respond($status, $message, $code)` for your own errors
- API responses are `application/json` by default
- `HEAD` requests are answered by the matching `GET` route
- `redirectAndExit($url)`, redirects and ends the request. `redirect($url)` still lets it go on
- `Request::$path`, the requested address without its query string
- The database connection opens when the first model is loaded (`DB_APP = true`)
- Documentation, in `doc/` and at docs.vilshub.net/zlw

## Fixed
- Boot failure on Linux, caused by the file name case of the `vilshub/*` packages
- 404 for a page address with a query string. The query is in `$app->router->params`, and is no longer part of the last item of `$app->router->data`
- A socket key `a|b` plugging its file when `a` is not in the address
- Second `plugToSocket()` of a system application crashing the page
- `maintenanceMode` sending the requested page along with the redirect
- `/zdash` crash, the `zdash` system application is no longer registered by default
- API routes not matching when the URL has a query string or a trailing slash, and dynamic ones matching a URL with one extra segment
- Every API route matching a URL was run, now only the first one registered
- An address holding a backslash could reach display files outside the content directory on Windows
- `create:queriesBank`, `create:db`, `use:db` and `initialize:db` crashes. `initialize:db` writes `.env` only once the connection worked
- `reset:schema` dropping the table without updating the tracker, `export:data` reporting every table as missing
- CLI prompts refusing `Y` and `N` in upper case, and looping when input is closed
- `Request::data()->fromStream($key)` returning the field `name` for every key
- `DBAnt` placeholders recognised only after `=`, `VALUES (?)`, `LIKE ?`, `> ?` and `IN (?)` now work
- `Validator` rules `alphaNum`, `integer`, `fullName`, `float`, `noSpace`, `notIn`, `callBack`, `minSize` and `maxSize` were accepted but never checked
- Cleaned input encoded twice, `<b>` is now `&lt;b&gt;` and not `&amp;lt;b&amp;gt;`
- `Auth` trait and middleware name collision, the trait is now `AuthTrait`
- `AuthTrait::verify()` crash, and `authorize()` letting the request go on after its redirect
- `guard()` of the `Auth` middleware and of `AuthTrait` sending the guarded page along with its redirect. The request now ends there, and the `Auth` sample answers 403 when no guest address is given
- `guard()`, `authorize()` and `CSRF::validateToken()` sending what was printed before the check along with their redirect
- `guard()` taking numbers written differently, such as `1e3` and `1000`, for the same value, crashing on a session value that is a list, and logging a warning when only one address is given
- System applications with `configInUse` set to `system` crashing every page. They are read from `app/data`
- `build:schema -new` printing PHP warnings when nothing is tracked or a schema file holds no table, and `seed:db` crashing on a seeder without data
- Schema, data and seed commands crashing when `DB_APP` is not `true`, they now say so
- Sample routes for `product` and `user` pages always showing the default page
- `showError("404")` and `validateData()` called inside a page sending the part already printed along with the 404 page
- `create:display --own-template` linking stylesheets that are not created, and a new block without its `small.css`
- A plug, such as one that keeps a page private, being left out when the address was written differently: `/ac-count` for `/account`, or `/index` for `/`. Socket keys now fit every address that opens the page, in any letter case, and a page does not open by its Windows short file name
- CSRF tokens made from the time, which could be guessed. They are random now
- `/anything/login` showing the login page, because of a sample route that is not needed: a page of one segment is found without a route
- Function arguments and database passwords shown or logged with an error

## Changed
- The `vilshub/*` packages (`http`, `dbant`, `validator`, `helpers`, `router`) are now part of the framework, in `app/lib/classes/system/core`. Import their classes in the exact case, such as `vilshub\http\Request` and `vilshub\dbant\DBAnt`
- A socket name missing from the socket file gives one clear warning
- `.env` is in `.gitignore`

## Upgrading from 1.3.x
- Take the new `app/init.php`, `app/lib` system files and `app/misc/php-ini` files together
- Remove every `vilshub/*` package from `composer.json`, then run `composer update`
- In `http/handlers/web.php`, replace `Request::$uri` with `Request::$path`, otherwise `/?a=b` is not seen as the root page
- An API handler that returns HTML or text must send its own `Content-Type`
- Error details need `ENVIRONMENT` to be exactly `development` or `testing`, any other value hides them. An error raised before `.env` is read is only in `logs/logdata.log`
- A dynamic API route does not match a URL with an extra segment anymore
- One pair of quotes around a whole `.env` value is now left out, a value that needs them takes one more pair
- Register `/api/user/me` before `/api/user/{id}`, the first matching route answers
- Output is held in memory until the request ends. A handler that streams or sends a large file must first run `while(ob_get_level()) ob_end_clean();`
- Input that breaks one of the `Validator` rules listed above is now rejected
- Cleaned text is encoded once, text stored by an earlier version stays encoded twice. Read passwords without `"clean"`: one that was cleaned before hashing and holds `&`, `<`, `>`, a quote or an accented letter does not match its old hash anymore
- In middlewares made with `--from=auth`, change `use Auth;` to `use AuthTrait;`. In middlewares copied from the `Auth` sample, replace `guard()` and `authorize()` with the new ones, the old ones send the protected page to visitors without access
- Take the `db`, `pdo` and `xPDO` keys of `config/app.php`
- Add `.env` to the `.gitignore` of your project. If it was committed before, run `git rm --cached .env` and change its passwords
- Remove the sample route `"/{[0-9a-zA-Z]+}"` (`$pattern`) from `http/routes/content.php` if you still have it. Pages of one segment work without it

# Version 1.3.0

## Added
- Pre-made system authentication middleware
- Added options for middleware to be created from a pre-made system middleware

## Fixed
- Fix CLI issue 


# Version 1.2.1

## Optimised
- Error handler to support capturing fatal error
- Optimised schema name validation during creation

## Fixed
- Error caused by backward compatibility with dbAnt library
- Error caused by blank lines in .env file


# Version 1.2.0

## Added
- Database seeding CLI feature
- Added feature which makes newly added classes via command line to be visible to composer

## Optimised
- Request Class
- Error Handling logic
- pretty_print() function with Kint Library

## Fixed
- Fixed empty error message display for some error types
- DB certificate check logic issue


# Version 1.1.0

## Added
- Command feature to create display block

## Optimised
- Some CLI internal functionalities
- Zlight code to use the latest version of vilhub/router library 

## Fixed
- Service creation issues
- PHP 8+ backward compatibility issues