# Sessions and access

A session starts with every request. Use it to remember who signed in, and a guard to keep others out of a page.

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
- [Limit the tries](rate-limiting.md#protect-the-sign-in), or a program can guess passwords all day.
- Use one message for both mistakes. Otherwise it tells a stranger which emails have accounts.

## Pages for members

A guard is a method that decides whether a page opens. Write it once, in a middleware:

```bash
php zlight create:middleware Member
```

```php
public function handle($page){
    if(!Session::exist("user_id")) redirectAndExit("/login");
    return true;
}
```

Then name it in `http/routes/pages.php`. For one page, in its route:

```php
"account" => [
    "pattern" => "/account",
    "content" => "home/pages/account.php",
    "guard"   => "Member"
]
```

For a whole part of the site, in a group. It covers every page under that address, new ones included:

```php
"groups" => [
    "/members" => ["guard" => "Member"]
],
```

| The guard | The visitor |
|---|---|
| Returns `true` | Sees the page |
| Returns anything else, or nothing | Gets the 403 page |
| Calls `redirectAndExit()` | Is sent there |

A new middleware returns `false`, so a page stays closed until you have written its check. Nothing of the page runs before the guards have agreed.

> [!IMPORTANT]
> Use `redirectAndExit()`, not `redirect()`. A plain redirect does not end the guard, which then has to answer too.

### Leave one page open

The login page of a guarded part must not be guarded itself. `false` drops the guards of its groups:

```php
"adminLogin" => [
    "pattern" => "/admin/login",
    "content" => "admin/pages/login.php",
    "guard"   => false
]
```

### See what is guarded

```bash
php zlight check:pages
```

It lists every page with its guards, or as open to everyone.

> [!WARNING]
> A guard protects pages only. The API routes behind them need their own check, since anyone can call them directly.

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

A mobile app or another server has no session. Give it an [API token](api-tokens.md).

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

A guard can ask it too, with a function in `pages.php`:

```php
"guard" => ["Member", fn($page, $app) => $app->loader->loadMiddleware("member")->can("edit-book")]
```

Both have to say yes. The method also works in a page, to hide a button, and in a controller, to refuse the action:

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
