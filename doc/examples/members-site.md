# Members and a welcome email

A small site where visitors sign up, sign in and see a page of their own. The welcome email is sent by a queued job, so nobody waits for it.

[Get the code](https://github.com/VilsHub/zionlight-examples/tree/master/members-site)

## What it shows

| Part | Where |
|---|---|
| Pages for members only, and for guests only | `http/routes/pages.php`, `middlewares/` |
| Forms that keep what was typed and show the mistakes | `controllers/Members.php`, `display/site/pages/` |
| Passwords kept as a hash, and limited tries | `controllers/Members.php` |
| An account and its email saved together | `models/UsersModel.php` |
| A job that sends mail and tries again when it fails | `jobs/SendWelcomeJob.php` |
| Tests of all this | `tests/MembersTest.php` |

The class folders are in `app/lib/classes/application`.

## Run it

You need PHP 8.0 or later with `pdo_mysql`, Composer and a MySQL server. In the folder `members-site`:

```bash
composer install
cp sample.env .env
```

Put your database account in `.env`, then make the database and its tables:

```bash
php zlight create:db members_site
php zlight build:schema -n
php zlight shine:@3000
```

Open `http://localhost:3000` and sign up. You land on your account page. The email is still waiting, so start the worker in another terminal:

```bash
php zlight work
```

```
[2026-12-30 19:09:42] Waiting for jobs. Stop with Ctrl+C
[2026-12-30 19:09:42] SendWelcome 1 done in 0.3 s
```

No mail server is set, so the message is a file in `logs/mail`. Open it with a mail program, or [name your mail server](../guides/mail.md).

## Who may see a page

The routes name a guard:

```php
"signup" => [
  "pattern" => "/signup",
  "content" => "site/pages/signup.php",
  "title"   => "Sign up",
  "guard"   => "Guest"
],
```

`Guest` sends someone who is signed in to the account page. `Member` does the opposite, for everything under `/account`:

```php
<?php
class Member extends Middleware
{
    //the guard of pages for members
    public function handle($page){
        if(!Session::exist("user_id")) redirectAndExit("/login");
        return true;
    }
}
```

## Saving the account

The model saves the account and adds the job in one transaction:

```php
public function register($name, $email, $password){
    $this->db->startTransaction();
    try {
        $added = $this->db->run($this->queries::add(), [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $id    = $added["rowCount"] > 0 ? (int) $added["lastInsertId"] : null;
        if($id !== null) Queue::add("SendWelcome", ["id" => $id]);
        $this->db->commit();
    } catch (Throwable $e) {
        $this->db->rollBack();
        throw $e;
    }
    return $id;
}
```

If either fails, neither is kept. There is never an account without its email, or an email for an account that does not exist.

The email is `UNIQUE` in the table, and the insert changes no row when it is taken:

```php
public static function add(){ //changes no row when the email is taken
    return "INSERT INTO `users` SET `name` = ?, `email` = ?, `password` = ? ON DUPLICATE KEY UPDATE `id` = `id`";
}
```

So one statement both checks and saves. Two people who send the same email at the same moment cannot both get it.

## The welcome email

```php
<?php
class SendWelcomeJob extends Job
{
    public $tries   = 3;  //then it is a failed job, see php zlight show:jobs
    public $wait    = 60; //seconds before the second try, twice as long before the third
    public $timeout = 60;

    public function handle($data){
        $user = $this->loader->loadModel("users")->find($data["id"]);
        if($user === null) return; //the account was deleted in the meantime

        Mail::to($user["email"], $user["name"])
            ->subject("Welcome")
            ->view("welcome", ["name" => $user["name"], "link" => getAppEnv("APP_URL")."/login"])
            ->deliver();
    }
}
```

The job gets the id and reads the account when it runs. `deliver()` throws when the mail server is down, so the job is tried again.

## Signing in

```php
public function signIn(){
    CSRF::validateToken($this->appConfig->CSRFName, "login_token");

    $email    = trim($this->text("email"));
    $password = $this->text("password");
    $typed    = ["email" => $email];
    $tooMany  = ["form" => "Too many tries. Wait 15 minutes"];

    if(!RateLimit::allow("login", 20, 900)) return $this->back("login", $typed, $tooMany);

    //Counted by the account that was found: MySQL finds ada@example.com for ADÁ@example.com too
    $user = $this->loader->loadModel("users")->findByEmail($email);
    $who  = $user === null ? "email ".strtolower($email) : "id ".$user["id"];
    if(!RateLimit::allow("login-account", 5, 900, $who)) return $this->back("login", $typed, $tooMany);

    if($user === null) password_hash("nobody", PASSWORD_DEFAULT); //takes as long as a check, so the time tells nothing
    if($user === null || !password_verify($password, $user["password"])){
        return $this->back("login", $typed, ["form" => "Wrong email or password"]);
    }

    RateLimit::clear("login-account", $who);
    $this->remember($user["id"]);
    redirect("/account");
}
```

- The visitor has 20 tries in 15 minutes and an account has 5, whoever makes them. After that the form says to wait.
- The tries are counted by the account that was found. MySQL ignores accents and case, so counting by the email as typed would give each spelling its own tries.
- The message is the same for an unknown email and a wrong password.
- `remember()` gives the session a new id before it stores who signed in.

## The tests

```bash
php zlight test
```

They run on a database of their own. This one signs up, checks that nobody waited for the email, and then runs the worker:

```php
public function testAVisitorSignsUpAndGetsAWelcome(){
    $this->signUp()->assertRedirect("/account");
    $this->get("/account")->assertStatus(200)->assertSee("Hello Ada");
    $this->assertCount(0, $this->mails()); //nobody waited for it

    $this->command("work --until-empty");
    $mail = $this->mails()[0];
    $this->assertSame(["ada@example.com"], $mail["to"]);
    $this->assertSame("Welcome", $mail["subject"]);
    $this->assertStringContainsString("Hello Ada", $mail["text"]);
}
```

## Before you use it for real

- Confirm the email address before you trust it. Here anyone can sign up with the address of someone else, and the form tells them whether an address has an account.
- Five wrong tries close an account for 15 minutes, also for its owner. Keep that time short.
- Add a way to choose a new password.
- [Harden the cookie](../guides/sessions-and-access.md#harden-the-cookie) and run the site over HTTPS.
- Keep the worker running with [systemd or cron](../guides/queues.md#run-the-worker).

## Read more

[Page routing](../guides/page-routing.md), [forms](../guides/forms.md), [sessions and access](../guides/sessions-and-access.md), [queues](../guides/queues.md), [rate limiting](../guides/rate-limiting.md) and [testing](../guides/testing.md).
