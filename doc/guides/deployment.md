# Deployment

Install without the development packages, point the web server at `public/`, and switch the environment to production.

## 1. Install

```bash
composer install --no-dev -o
```

`composer.lock` is ignored by git in a new project. Remove that line from `.gitignore` and commit the file, so that the server gets the same versions you tested.

## 2. Configure

Write a `.env` on the server. It is not part of the code, so never copy your own over:

```ini
ENVIRONMENT  =  production
DB_ENGINE    =  mysql
DB_APP       =  true
DB_HOST      =  127.0.0.1
DB_USER      =  my_site_app
DB_PASSWORD  =  a-long-random-password
DB_DATABASE  =  my_site
DB_CHARSET   =  utf8mb4
DB_SSL       =  false
```

Give the app its own database account, with rights on its own database only. The web server's user must be able to write to `logs/` and `cache/`.

## 3. Point the web server at public/

> [!WARNING]
> The document root must be `public/`, never the project's folder. One level too high puts `.env` and your code on the internet.

### Apache

`public/.htaccess` already sends every URL to `index.php`. It needs `mod_rewrite`, `mod_headers` and `AllowOverride All`:

```apache
<VirtualHost *:80>
    ServerName www.example.com
    DocumentRoot /var/www/my-site/public
    <Directory /var/www/my-site/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### nginx

```nginx
server {
    listen 80;
    server_name www.example.com;
    root /var/www/my-site/public;
    index index.php;

    location / {
        try_files $uri /index.php$is_args$args; #files in public/assets are served directly
    }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.1-fpm.sock;
    }
}
```

Change the socket to your PHP version. Serve the site over HTTPS, and set the [cookie options](sessions-and-access.md).

## 4. Build the tables

```bash
php zlight build:schema notes
```

A new database knows no schemas, so build each one by name.

## 5. Check it

```bash
php zlight check:pages
curl -i https://www.example.com/nope
curl -i https://www.example.com/.env
```

The first command must find no problem, and show a guard beside every private page. The two addresses must answer 404 with your own error page. If `/nope` shows the web server's page, the rewrite is not working. If `/.env` shows your settings, stop the server and fix the document root.

## Take the site down for a while

Set `maintenanceMode` to `true` in `config/app.php`. Every page then redirects to `/maintenance`, whose content is `display/maintenance/page.php`. API routes keep answering.

## Update the framework

```bash
composer update vilshub/zionlight-core
```

It gets the newest version that fits the one you have, and changes none of your files. Try it on your own machine and run your [tests](testing.md) before you update the server.

To give the server exactly the version you tested, take `composer.lock` out of `.gitignore`, commit it, and run `composer install` there.

Composer leaves out a new major version, since it can need changes in your project. To take it, read the upgrade notes in the [release notes](../../changelog.md), raise the number in `composer.json` and run the command again.

A project made before version 3.0.0 has the framework among its own files. The [release notes](../../changelog.md) say how to move it over once.
