# Configuration

Settings live in two files: `.env` for what changes from one machine to the next, and `config/app.php` for what belongs to the app.

## The .env file

```ini
ENVIRONMENT    =  development
DB_ENGINE      =  mysql
DB_APP         =  true
DB_HOST        =  127.0.0.1
DB_USER        =  my_site
DB_PASSWORD    =  secret
DB_DATABASE    =  my_site
DB_CHARSET     =  utf8mb4
DB_SSL         =  false
```

| Key | Meaning |
|---|---|
| `ENVIRONMENT` | `development`, `testing` or `production`. Error details are shown only in the first two |
| `DB_APP` | `true` when the app uses a database. With anything else it never connects |
| `DB_HOST` | The server. For another port, add it after a semicolon: `127.0.0.1;port=3307` |
| `DB_USER`, `DB_PASSWORD` | The account. Leave the password blank, or `""`, for none |
| `DB_DATABASE` | The database to use |
| `DB_CHARSET` | The connection's character set. Use `utf8mb4` so that every language and emoji fits |
| `DB_SSL` | `true` to connect over TLS |
| `DB_ENGINE` | `mysql`. `export:data` fails without it |

> [!IMPORTANT]
> Put comments on their own line: after a value they become part of it. One pair of quotes around the whole value is left out, so a value that really starts and ends with a quote needs a second pair.

### Your own keys

Add any key and read it with `getAppEnv()`. Every value is a string:

```ini
MAIL_FROM = hello@example.com
```

```php
$from = getAppEnv("MAIL_FROM");
```

Check for a switch with `=== "true"`, because the string `"false"` counts as true in PHP.

> [!IMPORTANT]
> `.env` holds passwords, so a new project's `.gitignore` leaves it out of git. Put new keys in `sample.env` too, without their secrets. After cloning a project, copy that file to `.env` and fill it in.

## config/app.php

It returns one object with every path and app setting. Change the values you need, but keep the key names, since the framework reads them.

| Key | Default | Meaning |
|---|---|---|
| `appName` | `YourAppName` | Part of the session cookie's name |
| `sessionExpiry` | 12 hours | The session cookie's lifetime, in seconds |
| `CSRFName` | `CSRF_Token` | The name of the token cookie set beside the session |
| `apiId` | `api` | The first segment of the addresses [API routes](api-routes.md) answer |
| `logFile` | `logs/logdata.log` | Where errors are written |
| `assetLinks` | See the file | Addresses of outside assets, for you to use in a fragment: `$app->config->assetLinks->dev["vUx"]` |
| `displayDir`, `plugsDir`, `fragmentsDir` | `display`, `plugs`, `fragments` | Where the [pages](blocks-and-contents.md) are kept |
| `modelsDir`, `controllersDir` and other `...Dir` keys | See the file | Where each kind of file is kept |

Inside a controller the object is `$this->appConfig`, and in a page or plug it is `$app->config`. You can add keys of your own:

```php
"pageSize" => 20,
```

```php
$size = $this->appConfig->pageSize;
```

## Page settings

The router's own settings are in `app/init.php`, with their defaults:

| Setting | Default | Meaning |
|---|---|---|
| `maintenanceMode` | `false` | `true` sends every page to the maintenance page. API routes keep working |
| `maintenanceURL` | `/maintenance` | Where it sends them |
| `error404File` | `display/error/contents/load/root/404.php` | The page for an unknown address |
| `defaultBaseFile` | `index.php` | The content file used when an address names none |
| `wordSeperator` | `-` | Left out of the address when it is matched to a file: `/about-us` opens `aboutus.php` |
| `useWordSeperator` | `true` | `false` turns that off |
| `maskExtension` | `.java` | An ending visitors may add: `/login.java` opens the same page as `/login` |

`app/init.php` is a framework file, so carry these over when you update it.

## config/authorization.php

Lists which roles hold each permission. [Sessions and access](sessions-and-access.md) shows how to check them.

## TLS to the database

With `DB_SSL = true` the server's certificate is checked against `app/misc/certs/DigiCertGlobalRootCA.crt.pem`. If your provider uses another authority, put its certificate in the same folder and point `db_certificate` in `config/app.php` at it.
