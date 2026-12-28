# Forms

Show the form in a page, send it to an API route, and redirect back to a page. The visitor can then refresh without sending it twice.

## 1. The form

`display/home/pages/contact.php`:

```php
<?php
$form = Session::get("contact_form") ?? ["values" => [], "errors" => []];
Session::set("contact_form", null); //shown once
?>
<h1>Contact us</h1>
<form method="post" action="/api/contact">
  <?php CSRF::putNodeToken("contact_token"); ?>

  <label>Email <input name="email" value="<?= htmlspecialchars($form["values"]["email"] ?? "") ?>"></label>
  <p class="error"><?= $form["errors"]["email"] ?? "" ?></p>

  <label>Message <textarea name="message"><?= htmlspecialchars($form["values"]["message"] ?? "") ?></textarea></label>
  <p class="error"><?= $form["errors"]["message"] ?? "" ?></p>

  <button>Send</button>
</form>
```

Give it, and the page the visitor lands on afterwards, a route in `http/routes/pages.php`:

```php
"contact"  => ["pattern" => "/contact", "content" => "home/pages/contact.php", "title" => "Contact us"],
"thankyou" => ["pattern" => "/thank-you", "content" => "home/pages/thankyou.php", "title" => "Thank you"],
```

## 2. The handler

```bash
php zlight create:controller Contact
```

Add a route to `http/handlers/api.php`:

```php
Request::post("/api/contact", "Contact@send");
```

And the method to the controller:

```php
public function send(){
    CSRF::validateToken($this->appConfig->CSRFName, "contact_token");

    $email   = Request::data()->fromPost("email");
    $message = Request::data()->fromPost("message");
    $email   = is_string($email) ? trim($email) : ""; //a form field can be sent as a list
    $message = is_string($message) ? trim($message) : "";

    $this->validator->validateInput("email", [
        "required" => "Enter your email",
        "email"    => "That is not an email address"
    ], $email);
    $this->validator->validateInput("message", [
        "required"       => "Write a message",
        "maxLength:2000" => "Use 2000 characters or fewer"
    ], $message);

    if(!$this->validator->status){
        $errors = array_column(json_decode($this->validator->errors, true)["log"], "message", "name");
        Session::set("contact_form", ["values" => ["email" => $email, "message" => $message], "errors" => $errors]);
        redirect("/contact");
        return;
    }

    //save it or send it here
    redirect("/thank-you");
}
```

- `$this->validator->errors` is a JSON list. `array_column()` turns it into one message per field name.
- What the visitor typed and the messages wait in the session for the one page view after the redirect.

## The token

`CSRF::putNodeToken("contact_token")` prints a hidden field with a secret that is also in the session. `CSRF::validateToken()` compares the two, so that another site cannot send the form in a visitor's name.

- Give each form its own token name.
- A wrong or missing token redirects to `/error/419`, whose page is `display/error/419.php`, and ends the request.
- A token works once. A second tab that still shows the old form has to be reloaded.

## Forms sent by a script

When a script sends the form, answer with JSON instead of a redirect. The validator's list is ready to send:

```php
if(!$this->validator->status){
    http_response_code(422);
    echo $this->validator->errors;
    return;
}
echo json_encode(["ok" => true]);
```

vUX's [FormValidator](https://docs.vilshub.net/vux/reference/form-validator/) has the same rules in the browser. For files, see [uploads](requests.md#uploads), and add `enctype="multipart/form-data"` to the form.
