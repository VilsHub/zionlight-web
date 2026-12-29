# Installation

Create a project with Composer, start the built-in server and open it in a browser.

## Requirements

| Needed | Why |
|---|---|
| PHP 8.0 or later | The framework's language level |
| [Composer](https://getcomposer.org) | Installs the project, and refreshes the class list when you add classes |
| The `pdo_mysql` extension and a MySQL server | Only for a project that uses a database |
| The `fileinfo` extension | Only for the `mimeExt` validation rule |
| The `openssl` extension | Only for [encryption](../guides/encryption.md) |

## 1. Create the project

```bash
composer create-project --prefer-dist vilshub/zionlight-web my-site dev-master
cd my-site
```

> [!IMPORTANT]
> Keep `dev-master` at the end. Without it Composer installs the last tagged release, which may be older than these pages. Versions before 1.4.0 do not start on Linux.

## 2. Start the server

Run every `php zlight` command from the project's root folder.

```bash
php zlight shine:@3000
```

It serves the project until you press <kbd>Ctrl</kbd> + <kbd>C</kbd>. Open `http://localhost:3000` and you see the welcome page.

## 3. Look around

A new project comes with a few sample pages:

| Address | Shows |
|---|---|
| `/` | The welcome page |
| `/login` | A page with its own title |
| `/product/shoes` | A page that takes a value from the address |
| `/nothing-here` | The 404 page |
| `/api/sample` | A JSON answer |

## 4. Name your app

Set `appName` in `config/app.php`. It becomes part of the session cookie's name, so two apps on one domain need different names. Use letters, digits, `-` and `_` only.

```php
"appName" => "MySite",
```

## Connect a database

Skip this if your site needs none. Run the wizard and answer its questions:

```bash
php zlight initialize:db
```

It connects with your answers, creates the database if it is missing, and then saves them in `.env`. [Configuration](../guides/configuration.md) lists every key if you prefer to edit that file yourself.

```bash
php zlight current:db
```

With `DB_APP = true`, every command except `initialize:db`, `create:db` and `use:db` connects to the database first, so set it up before running the others.

## Next

Make [your first page](first-page.md).
