# Build a notes site

Build a small site that lists notes from MySQL, shows each one at its own address and adds new ones with a form. It uses every part once: a layout, page routes, a data function, a model and a controller.

## What you will build

| Address | Shows |
|---|---|
| `/notes` | The list |
| `/notes/view/1` | One note, or the 404 page |
| `/notes/new` | The form |
| `POST /api/notes` | Saves a note and redirects to it |

Start from a [new project](../get-started/installation.md) with its database connected: `php zlight current:db` should name your database.

## 1. The layout

The notes get their own layout:

```bash
php zlight create:display Notes --own-template
```

Replace the contents of `display/notes/layout.php`:

```php
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php $page->section("head"); ?>
  </head>
  <body>
    <?php $page->section("header"); ?>
    <main><?php $page->content(); ?></main>
  </body>
</html>
```

`display/notes/sections/head.php` already prints the title and links the stylesheet. Replace `display/notes/sections/header.php`:

```php
<header>
  <a href="<?= $page->url("notes") ?>">Notes</a>
  <a href="<?= $page->url("newNote") ?>">New note</a>
</header>
```

`url()` makes the address from a route's name, so the links follow when you change an address.

## 2. The routes

In `http/routes/pages.php`, add a group to `groups`. It gives the layout to every page under `/notes`:

```php
"/notes" => [
  "layout"   => "notes/layout.php",
  "sections" => [
    "head"   => "notes/sections/head.php",
    "header" => "notes/sections/header.php"
  ]
],
```

And three pages to `routes`:

```php
"notes" => [
  "pattern" => "/notes",
  "content" => "notes/pages/index.php",
  "title"   => "All notes",
  "data"    => "Notes@all"
],
"newNote" => [
  "pattern" => "/notes/new",
  "content" => "notes/pages/new.php",
  "title"   => "New note"
],
"note" => [
  "pattern" => "/notes/view/;id:[0-9]+",
  "content" => "notes/pages/view.php",
  "data"    => "Notes@show"
],
```

`;id:[0-9]+` takes a number and calls it `id`. The `data` lines name methods of a controller, which load what the page shows. You write them in step 5.

## 3. The table

```bash
php zlight create:schema notes -create.table notes
```

Replace the contents of `setup/schemas/notes.sql`:

```sql
-- Table name:notes
CREATE TABLE IF NOT EXISTS `notes` (
  `id` int NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Keep the first line: the tools read the table's name from it. Then build the table:

```bash
php zlight build:schema notes
```

## 4. The model

```bash
php zlight create:queriesBank Notes
php zlight create:model Notes
```

Replace the contents of `app/lib/classes/application/queries/NotesQueries.php`. Each method returns one statement, with a `?` for every value:

```php
<?php
class NotesQueries
{
    public static function all(){
        return "SELECT `id`, `title`, `created_at` FROM `notes` ORDER BY `id` DESC";
    }
    public static function find(){
        return "SELECT `id`, `title`, `body`, `created_at` FROM `notes` WHERE `id` = ?";
    }
    public static function add(){
        return "INSERT INTO `notes` SET `title` = ?, `body` = ?";
    }
}
```

Replace the contents of `app/lib/classes/application/models/NotesModel.php`:

```php
<?php
class NotesModel extends Model
{
    private $queries;

    function __construct(Loader $loader){
        parent::__construct($loader);
        $this->queries = $this->loader->loadQueriesBank("notes");
    }

    public function all(){
        return $this->db->run($this->queries::all())["data"] ?: [];
    }
    public function find($id){
        return $this->db->getRecord($this->queries::find(), [$id]);
    }
    public function add($title, $body){
        return $this->db->run($this->queries::add(), [$title, $body])["lastInsertId"];
    }
}
```

## 5. The controller

```bash
php zlight create:controller Notes
```

Replace the contents of `app/lib/classes/application/controllers/Notes.php`:

```php
<?php
use vilshub\http\Request;

class Notes extends Controller
{
    //pages
    public function all($page){
        return ["notes" => $this->loader->loadModel("notes")->all()];
    }

    public function show($page){
        $note = $this->loader->loadModel("notes")->find($page->params["id"]);
        if($note === null) $page->showError(404);

        $page->title = $note["title"];
        return ["note" => $note];
    }

    //the form
    public function create(){
        global $app;
        CSRF::validateToken($this->appConfig->CSRFName, "note_token");

        $title = $this->text("title");
        $body  = $this->text("body");
        $this->validator->validateInput("title", [
            "required"      => "Enter a title",
            "maxLength:120" => "Use 120 characters or fewer"
        ], $title);
        $this->validator->validateInput("body", ["required" => "Write something"], $body);

        if(!$this->validator->status){
            $errors = array_column(json_decode($this->validator->errors, true)["log"], "message", "name");
            Session::set("note_form", ["values" => ["title" => $title, "body" => $body], "errors" => $errors]);
            redirect($app->router->url("newNote"));
            return;
        }

        $id = $this->loader->loadModel("notes")->add($title, $body);
        redirect($app->router->url("note", ["id" => $id]));
    }

    private function text($field){
        $value = Request::data()->fromPost($field);
        return is_string($value) ? trim($value) : ""; //a field can be sent as a list
    }
}
```

`show()` runs before the layout, so it can still set the title. `showError()` ends the request, so an unknown number never reaches the page.

The form is sent to an API route. Add it to `http/handlers/api.php`:

```php
Request::post("/api/notes", "Notes@create");
```

## 6. The pages

The list, in `display/notes/pages/index.php`:

```php
<?php $notes = $page->data["notes"]; ?>
<h1>Notes</h1>
<?php if(!$notes): ?>
  <p>Nothing here yet.</p>
<?php endif; ?>
<ul>
  <?php foreach($notes as $item): ?>
    <li><a href="<?= $page->url("note", ["id" => $item["id"]]) ?>"><?= htmlspecialchars($item["title"]) ?></a></li>
  <?php endforeach; ?>
</ul>
```

One note, in `display/notes/pages/view.php`:

```php
<?php $note = $page->data["note"]; ?>
<h1><?= htmlspecialchars($note["title"]) ?></h1>
<p><?= nl2br(htmlspecialchars($note["body"])) ?></p>
<small><?= $note["created_at"] ?></small>
```

The form, in `display/notes/pages/new.php`:

```php
<?php
$form = Session::get("note_form") ?? ["values" => [], "errors" => []];
Session::set("note_form", null); //shown once
?>
<h1>New note</h1>
<form method="post" action="/api/notes">
  <?php CSRF::putNodeToken("note_token"); ?>
  <p>
    <label>Title <input name="title" value="<?= htmlspecialchars($form["values"]["title"] ?? "") ?>"></label>
    <strong><?= $form["errors"]["title"] ?? "" ?></strong>
  </p>
  <p>
    <label>Text <textarea name="body"><?= htmlspecialchars($form["values"]["body"] ?? "") ?></textarea></label>
    <strong><?= $form["errors"]["body"] ?? "" ?></strong>
  </p>
  <button>Save</button>
</form>
```

Titles and texts come from visitors, so every one is printed through `htmlspecialchars()`.

## Try it

Run `php zlight check:pages`: it should list the three pages and find no problem. Then start the server with `php zlight shine:@3000` and open `http://localhost:3000/notes`.

1. Choose **New note** and save the empty form. It comes back with a message beside each field.
2. Fill it in and save. You land on the note, and its title is in the browser's tab.
3. Open `/notes/view/999`. The 404 page answers.
4. View the source of two pages: the layout is the same, and only the title and the contents differ.

## Fill it with sample data

```bash
php zlight create:seeder notes --table-name=notes --record-size=25
```

In `setup/seeders/notes.php`, add the columns after the `$fake` line:

```php
$data = [
    "title" => $fake->text($recordSize, "chars:40"),
    "body"  => $fake->text($recordSize, "chars:300")
];
```

```bash
php zlight seed:db notes
```

## Where to go next

- Let only members add notes with a [guard](../guides/sessions-and-access.md).
- Give one page its own stylesheet with a [section](../guides/layouts-and-sections.md) in the head.
- [Deploy it](../guides/deployment.md).
