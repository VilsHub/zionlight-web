# Version 3.0.1

## Added
- An "Examples" section in the documentation, with a complete project to run

## Fixed
- The sign-in sample of the rate limiting guide counts the tries by account. It counted by the email as typed, and an accent in it gave new tries. Change your own code if you copied it

# Version 3.0.0

The framework is now a Composer package, `vilshub/zionlight-core`, shared with Zion Light API Server. A project holds only its own files, and `composer update` updates the framework. Pages, routes, classes, schemas and commands work as before, but an existing project has to be moved over once.

## Added
- `composer update vilshub/zionlight-core` updates the framework
- Keys missing from `config/app.php` get their defaults, so an update does not need a new config

## Changed
- `app/init.php` and `zlight` only start the package. The folders `app/assets/templates`, `app/misc`, `app/lib/classes/system`, `app/lib/traits/system` and `app/lib/functions/system` are gone
- `maintenanceMode` and `maintenanceURL` are set in `config/app.php`, and no longer in `app/init.php`
- `httpTerminate()` keeps your message for any error status, and answers a code that is not one with 500, where it was 200
- `php zlight` shows the version of the core

## Upgrading from 2.x
1. Commit your project first, so that you can go back. If you changed files of the framework, note the changes: they do not carry over. A class of your own with the name of a [framework class](https://github.com/VilsHub/zionlight-core/tree/master/src) needs another name
2. In `composer.json`, replace `level-2/dice` and `phpmailer/phpmailer` under `require` with `"vilshub/zionlight-core": "^1.0"`. Under `autoload`, remove the `system` folders from `classmap`, and the whole `files` and `exclude-from-classmap` lists
3. Delete `app/assets/templates`, `app/misc`, `app/lib/classes/system`, `app/lib/traits/system` and `app/lib/functions/system`. Keep a certificate or PHP settings of your own from `app/misc` elsewhere
4. Take the new `app/init.php` and `zlight` from the [repository](https://github.com/VilsHub/zionlight-web)
5. In `config/app.php`, remove `$miscDir` and the `$miscFiles` list, and set `"miscFiles" => (object) []`. Name only files of your own in it, such as `"db_certificate"`. If you had set `maintenanceMode` or `maintenanceURL` in `app/init.php`, add them here
6. Run `composer update`, then `php zlight` and `php zlight check:pages`

# Version 2.1.0

## Added
- Your own commands. `php zlight create:command Report` makes a class whose `handle()` runs with `php zlight report`. It reads arguments and options, prints and asks, and ends with a status that cron can read. `php zlight` lists them
- `Cache`: keeps the result of slow work in files for as long as you say, and counts safely when many requests arrive at once. `php zlight clear:cache` empties it
- `RateLimit`: lets a visitor do something only so many times in a while, and answers 429 after that. It works in API routes and as the guard of a page
- `Crypt`: seals text with a key in `.env`, so that a stolen database does not give it away. `php zlight create:key` makes the key
- `Paginator`: reads one page of the rows of a query and counts them all, with ready links to the other pages
- `Mail`: sends messages through the mail server of `.env`, with a layout, attachments and a plain text version. Without a server they become files in `logs/mail`. `php zlight send:mail` tries it out
- `Queue` and jobs: `Queue::add("SendWelcome", ["id" => 7])` has `php zlight work` do slow work after the visitor got an answer, with new tries when it fails. `php zlight create:job` makes one
- Scheduled tasks: list commands and their times in `config/schedule.php`, and one entry in cron runs them with `php zlight run:schedule`. `php zlight show:schedule` shows what comes next
- `Events`: `Events::fire("order.paid", ["id" => 5])` runs the listeners and jobs that `config/events.php` lists for it. `php zlight create:listener` makes a listener, `php zlight show:events` shows what is missing
- `HttpClient`: calls other services, with a time limit, retries and checked certificates. Tests give the answers themselves and never reach the service
- Translations: `t("welcome", ["name" => "Ada"])` reads the texts of `lang/`, with forms for one or many. `Lang::fromVisitor()` follows the browser
- `ApiToken`: tokens for mobile apps and other servers, stored as hashes, with limits on what they may do and for how long. `php zlight create:tokens` makes the schema
- `SocialLogin`: sign-in with Google, GitHub and others, on the package league/oauth2-client
- `php zlight shell`: runs PHP as you type it, with your project loaded. It needs PsySH
- Tests with PHPUnit: `php zlight create:test Books` and `php zlight test`. They send real requests to a private copy of the site, with the database of `.env.testing`
- A "Zion Light Web and Laravel" page in the documentation, which compares the two feature by feature
- `zlight` can be called from any folder

## Changed
- A command that fails ends with status 1, where it was 0. This includes `create:db` for a database that exists, `import:data` without its file and a schema that does not build, so check scripts that run these
- `php zlight` no longer starts a session, so a cron job leaves no session files behind

## Fixed
- A project with a package that brings Symfony's `dd()` and `dump()` ended in "Cannot redeclare dd()"

## Upgrading from 2.0.x
1. Take the new `zlight`, `app/init.php`, `app/lib` system files, `app/assets/templates`, `phpunit.xml`, `config/schedule.php` for scheduled tasks, `config/events.php` for events and `lang/` for translations. Add `app/lib/classes/system/testing/` to the `classmap` of `composer.json`, then run `composer dump-autoload -o`. A class of your own named `Command`, `Cache`, `RateLimit`, `Crypt`, `Paginator`, `Mail`, `Queue`, `Job`, `Timetable`, `TaskCommands`, `MoreCommands`, `Events`, `Listener`, `HttpClient`, `HttpResponse`, `Lang`, `ApiToken`, `SocialLogin`, `AppTest`, `Testing`, `OwnCommands`, `JobCommands`, `TestServer` or `TestResponse`, or a function named `t`, needs another name first
2. Take the `cache/` folder with its `.gitignore`, and let the web server's user write to it
3. For the tests, add `.env.testing` and `logs/testing.log` to `.gitignore`, put `"prefer-stable": true` in `composer.json`, and run `composer require --dev "phpunit/phpunit:^9.6 || ^10.5 || ^11.5@stable"`
4. To encrypt, run `php zlight create:key`. It writes `APP_KEY` in `.env`. Keep a copy of the key
5. For mail, run `composer require "phpmailer/phpmailer:^6.10 || ^7.0"`, take the `mails/` folder, add the `MAIL_` keys of `sample.env` to `.env`, and `logs/mail/` to `.gitignore`
6. For API tokens on Apache, take the `Authorization` lines of `public/.htaccess`
7. Optional: add `cacheDir`, `mailsDir`, `mailLogDir`, `jobsDir`, `scheduleFile`, `eventsFile`, `listenersDir`, `langDir`, `language`, `commandsDir` and `commandFileSuffix` to `config/app.php`, as in the sample. Without them the folders are `cache`, `mails`, `logs/mail`, `lang`, and `commands`, `jobs` and `listeners` in `app/lib/classes/application`

# Version 2.0.1

## Added
- A "Core features" page in the documentation

# Version 2.0.0

The pages of a site are now listed in one file, `http/routes/pages.php`. It replaces plug and socket, the route map and the chain of display blocks. Existing sites must follow the upgrade steps below. API routes, models, controllers and commands for the database work as before.

## Added
- `http/routes/pages.php`: each route says its address, contents, layout, title, guard, data and sections. Groups give these to every page under an address
- Values in an address have names: `/user/;id:[0-9]+` gives `$page->params["id"]`
- Guards. Only `true` opens a page, anything else is a 403. A misspelled key in the file is an error, so it cannot leave a page open
- `data`, a function that loads what a page needs before the layout runs, and can set the title or answer 404
- `$page` in every layout, section and content file: `title`, `params`, `query`, `data`, `section()`, `content()`, `url()` and `showError()`
- `$page->url($route, $values)` and `$app->router->url()` make an address from the name of a route
- `php zlight check:pages` lists every page with its guards, and names what is wrong in the file
- A middleware made with `create:middleware` has a `handle($page)` method, ready to be used as a guard. It returns `false` until you write the check
- Your own page for each error status, 403 included

## Changed
- Only addresses in `pages.php` open. A page is no longer found by its file name
- `create:display` makes `layout.php`, `sections/` and `pages/`. `--block-name` is now `--layout-name`
- A mistake in the list of pages is shown with its details in `development`
- A system application is set up with `routeFiles` (`pages`, `apiHandler`) and `displayDir`
- A `:` in the pattern of an API route has no meaning anymore
- `/error/403` and `/error/404` are not addresses of their own anymore. The files of `errors` in `pages.php` are shown where the error happens

## Fixed
- An API route with a number in its address also answering other spellings of it, such as `/api/1e1/5` for `/api/10/{id}`

## Removed
- `http/routes/content.php`, `http/routes/socket.php` and `http/handlers/web.php`
- `$app->router`: `plugToSocket()`, `showContent`, `listen()`, `error()`, `data`, `params`, `validateData()`, and the settings `defaultBaseFile`, `error404File`, `error404URL`, `dynamicRoute`, `maskExtension`, `useWordSeperator` and `wordSeperator`
- `$app->getFragment()`, `getDisplayBlock()`, `getLoadBase()`, `getDisplayFile()` and `setPageTitle()`, and the same methods of `$systemAppsHandler`
- `Route::block()`, `type()`, `dynamicInfo()` and `parseRegex()`
- `contentsFolder`, `plugsDir` and `fragmentsDir` of `config/app.php`

## Upgrading from 1.x
Coming from 1.3.x, follow the steps of 1.4.0 below as well, except those about `http/handlers/web.php` and `http/routes/content.php`.

1. Take the new `app/init.php`, `zlight`, `app/lib` system files and `app/assets/templates`, and run `composer dump-autoload -o`
2. In `config/app.php`, add `"pagesFile" => $root."/http/routes/pages.php"` and remove `contentsFolder`, `plugsDir` and `fragmentsDir`
3. Take the sample `http/routes/pages.php`, and write a route for **every** page, those that were found by their file name included. Your files may stay where they are: name them by their path under `display/`
4. Turn the old parts into the new ones:

| 1.x | 2.0 |
|---|---|
| A condition of `web.php` | A group with a `layout` |
| `"/:user/{[0-9]+}" => "/root"` | `"pattern" => "/user/;id:[0-9]+"` with its `content` |
| `$app->router->plugToSocket("links")` | `$page->section("links")` |
| A page key of a socket | `sections` of that route |
| The `"*"` key of a socket | `everyPage`, or `sections` of a group |
| A plug that guards a page | `guard` of the route or group, which must return `true` |
| A plug that loads data | `data` of the route |
| `$app->getFragment("home", "head.php")` | `$page->section("head")` |
| `$app->router->showContent` | `$page->content()` |
| `$app->setPageTitle("...")` | `title` of the route, or `$page->title` in its data function |
| `$app->router->data[0]` | `$page->params["id"]` |
| `$app->router->params` | `$page->query` |
| `$app->router->validateData(["a", "b"])` | A pattern: `;size:a\|b` |

5. **Values of an address are not escaped anymore.** Print `$page->params` through `htmlspecialchars()`. They are decoded, so take `rawurldecode()` away
6. A `*` plug and a page's own plug were both printed. A page's own section now replaces the common one, so use two sections, or list both files
7. An address with hyphens needs them in its pattern, and `/login.java` needs a route of its own
8. Move the error pages to `display/error/403.php` and `404.php`, or name your own under `errors`. Remove the `ErrorDocument` lines from `public/.htaccess`
9. For each system application in `config/applications.php`, leave `pages` and `apiHandler` in `routeFiles`, put `displayDir` in place of `displayMaps`, and write its `http/routes/pages.php`
10. Delete `http/routes/content.php`, `http/routes/socket.php` and `http/handlers/web.php`
11. Run `php zlight check:pages`, and see that every private page has its guard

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
