# Sessions and access

A session starts with every request. Use it to remember who signed in, and a plug to keep others out of a page.

## Session values

```php
Session::set("user_id", 5);
Session::get("user_id");   // 5, or null when it is not set
Session::exist("user_id"); // true
Session::clean();          // ends the session
```

The cookie lasts as long as `sessionExpiry` in `config/app.php`, 12 hours by default.

## Sign in

Store only a hash of the password, made with PHP's `password_hash()`:

```php
$hash = password_hash($password, PASSWORD_DEFAULT);
```

Send the login [form](forms.md) to a controller. This assumes a `UsersModel` with a `findByEmail()` method that returns the row:

```php
public function signIn(){
    CSRF::validateToken($this->appConfig->CSRFName, "login_token");

    $email    = Request::data()->fromPost("email");
    $password = Request::data()->fromPost("password");
    $user     = is_string($email) ? $this->loader->loadModel("users")->findByEmail($email) : null;

    if($user === null || !is_string($password) || !password_verify($password, $user["password"])){
        Session::set("login_error", "Wrong email or password");
        redirect("/login");
        return;
    }

    session_regenerate_id(true);
    Session::set("user_id", $user["id"]);
    Session::set("role", $user["role"]);
    redirect("/account");
}
```

- `session_regenerate_id()` gives the session a new id, so one planted before the sign-in is useless.
- Use one message for both mistakes. Otherwise it tells a stranger which emails have accounts.

## Pages for members

Write the check once, in a middleware:

```bash
php zlight create:middleware Member
```

```php
public function only(){
    if(!Session::exist("user_id")) redirectAndExit("/login");
}
```

A plug calls it. `display/home/plugs/membersOnly.php`:

```php
<?php $app->loader->loadMiddleware("member")->only();
```

Give the block a [socket](plug-and-socket.md) on its first line, before any HTML:

```php
<?php $app->router->plugToSocket("pageGuard"); ?>
```

And list the private pages in `http/routes/socket.php`:

```php
"pageGuard" => [
    "account" => $config->displayDir."/home/".$config->plugsDir."/membersOnly.php",
    "orders"  => $config->displayDir."/home/".$config->plugsDir."/membersOnly.php"
],
```

For a block that is private as a whole, such as an admin area, one `"*"` key covers every page, new ones included.

> [!WARNING]
> A plug protects pages only. The API routes behind them need their own check, since anyone can call them directly.

## API routes for members

Add a second method that answers instead of redirecting, and says whether to go on:

```php
public function check(){
    if(Session::exist("user_id")) return true;
    ErrorHandler::respond(401, "Sign in first", 1004);
    return false;
}
```

```php
public function orders(){
    if(!$this->loader->loadMiddleware("member")->check()) return;
    echo json_encode(["id" => Session::get("user_id")]);
}
```

Call it at the top of each method. A check in the constructor cannot stop the method from running.

## Roles and permissions

`config/authorization.php` maps each permission to the roles that hold it:

```php
<?php
return [
    "delete-book" => ["admin"],
    "edit-book"   => ["admin", "editor"]
];
```

Add a check to the same middleware:

```php
public function can($permission){
    global $config;
    return in_array(Session::get("role"), $config->permissions[$permission] ?? [], true);
}
```

It works in a page, to hide a button, and in a controller, to refuse the action:

```php
if(!$this->loader->loadMiddleware("member")->can("delete-book")){
    ErrorHandler::respond(403, "You are not allowed to do that", 1005);
    return;
}
```

A permission that is not listed is refused, so a typing mistake never opens a door. Hiding the button is not enough on its own: always check in the controller too.

## Harden the cookie

Set these in `php.ini` on a live server:

```ini
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = Lax
session.use_strict_mode = 1
```

`Lax` stops other sites from sending your visitors' cookie with a `POST`. Keep the [form token](forms.md#the-token) as well.
