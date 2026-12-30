# Translations

Write the texts of your site once for each language, and `t()` prints the one the visitor reads.

## The files

Each language is a file in `lang/`, named by its code: `en.php`, `fr.php`, `pt-BR.php`. All have the same keys:

```php
return [
    "welcome" => "Bienvenue, {name}",
    "cart"    => [
        "empty" => "Votre panier est vide",
    ],
];
```

## Print a text

```php
<h1><?= htmlspecialchars(t("welcome", ["name" => $user["name"]])) ?></h1>
<p><?= htmlspecialchars(t("cart.empty")) ?></p>
```

> [!IMPORTANT]
> `t()` does not escape HTML, so keep `htmlspecialchars()` around it.

A text the language lacks comes from the site's first language. When that lacks it too, the key is printed.

## Choose the language

`language` in `config/app.php` is the first language of the site, `en` unless you change it. To follow the visitor's browser instead:

```php
Lang::fromVisitor();
```

In `http/routes/pages.php`, put that line above `return`. It then runs for every page and every [API route](api-routes.md). Give the page its language too: `<html lang="<?= Lang::language() ?>">`.

To let the visitor choose, keep the choice in the session:

```php
if(in_array($choice, Lang::languages(), true)) Session::set("language", $choice);
```

```php
Session::exist("language") ? Lang::use(Session::get("language")) : Lang::fromVisitor();
```

| Call | Does |
|---|---|
| `t($key, $values)` | The text in the language in use |
| `Lang::get($key, $values, "fr")` | The text in one language, such as for a [mail](mail.md) |
| `Lang::has($key)` | Whether the language in use has it |
| `Lang::language()` | The code of the language in use |
| `Lang::languages()` | The codes there are files for |
| `Lang::use($code)` | Changes the language for this request |

## One or many

Give the forms of a text as a list, and pass `count`:

```php
"items" => ["0" => "No items", "one" => "{count} item", "other" => "{count} items"],
```

```php
t("items", ["count" => 3]); // 3 items
```

A number written out, such as `"0"`, wins. The names of the forms are `zero`, `one`, `two`, `few`, `many` and `other`, and each language uses some of them: Russian has `one`, `few` and `many`, and Yoruba only `other`. Always give `other`, which is used when a form is missing.

## Good to know

- Dates and numbers are not translated. PHP's `intl` extension does that.
