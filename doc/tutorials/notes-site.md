# Build a notes site

Build a small site that lists notes from MySQL, shows each one at its own address and adds new ones with a form. It uses every part once: a display block, page routes, plugs and sockets, a model and a controller.

## What you will build

| Address | Shows |
|---|---|
| `/notes` | The list |
| `/notes/view/1` | One note, or the 404 page |
| `/notes/new` | The form |
| `POST /api/notes` | Saves a note and redirects to it |

Start from a [new project](../get-started/installation.md) with its database connected: `php zlight current:db` should name your database.

## 1. The block

The notes get their own layout:

```bash
php zlight create:display Notes --title=Notes --own-template
```

Replace the contents of the block, `display/notes/notes.php`:

```php
<?php $app->router->plugToSocket("noteData"); ?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <?php $app->getFragment("notes", "head.php"); ?>
    <?php $app->router->plugToSocket("noteTitle"); ?>
  </head>
  <body>
    <?php $app->getFragment("notes", "header.php"); ?>
    <main><?php $app->router->showContent; ?></main>
  </body>
</html>
```

It has two sockets. `noteData` comes before any HTML, for work that must happen first. `noteTitle` lets each page bring its own title, so the shared head has none. Replace `display/notes/fragments/head.php`:

```php
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/assets/css/blocks/notes/sample.css">
```

And `display/notes/fragments/header.php`:

```php
<header>
  <a href="/notes">Notes</a>
  <a href="/notes/new">New note</a>
</header>
```

## 2. The routes

Add two entries to the array in `http/routes/content.php`:

```php
"/notes"                  => "/root",
"/notes/:view/{^[0-9]+$}" => "/root",
```

The first covers `/notes` and `/notes/new`. The second takes a number, and `:view` names the file it opens.

Then send these addresses to the new block. In `http/handlers/web.php`, add a condition above the last `else`:

```php
}else if(Route::block("/notes", Request::$path)){

    $block      = $app->getDisplayBlock("notes", "notes.php");
    $baseDir    = $app->getLoadBase("notes");
    $app->router->listen($block, $baseDir);

```

Open `/notes`: the sample page of the block shows, with your header above it. PHP warns that the two sockets are not defined yet. That comes in step 5.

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

## 5. The plugs

The single note is needed twice: its title in the head, its text in the page. Load it once, in `display/notes/plugs/loadNote.php`:

```php
<?php
global $note;
$note = $app->loader->loadModel("notes")->find($app->router->data[0] ?? 0);
if($note === null) $app->router->showError("404");
```

`showError()` ends the request, so an unknown number never reaches the page.

Now the titles. `display/notes/plugs/viewTitle.php` uses the loaded note:

```php
<?php global $note; ?>
<title><?= htmlspecialchars($note["title"]) ?></title>
```

`display/notes/plugs/newTitle.php`:

```php
<title>New note</title>
```

`display/notes/plugs/listTitle.php`:

```php
<title>All notes</title>
```

Connect them in `http/routes/socket.php`, by adding to its array:

```php
"noteData" => [
    "view"  => $config->displayDir."/notes/plugs/loadNote.php"
],
"noteTitle" => [
    "view"  => $config->displayDir."/notes/plugs/viewTitle.php",
    "new"   => $config->displayDir."/notes/plugs/newTitle.php",
    "notes" => $config->displayDir."/notes/plugs/listTitle.php"
],
```

The order matters. Every address here contains `notes`, and only the first key that fits is used, so `notes` comes last.

## 6. The pages

The list, in `display/notes/contents/load/root/index.php`:

```php
<?php $notes = $app->loader->loadModel("notes")->all(); ?>
<h1>Notes</h1>
<?php if(!$notes): ?>
  <p>Nothing here yet.</p>
<?php endif; ?>
<ul>
  <?php foreach($notes as $item): ?>
    <li><a href="/notes/view/<?= $item["id"] ?>"><?= htmlspecialchars($item["title"]) ?></a></li>
  <?php endforeach; ?>
</ul>
```

One note, in `display/notes/contents/load/root/view.php`:

```php
<?php global $note; ?>
<h1><?= htmlspecialchars($note["title"]) ?></h1>
<p><?= nl2br(htmlspecialchars($note["body"])) ?></p>
<small><?= $note["created_at"] ?></small>
```

The form, in `display/notes/contents/load/root/new.php`:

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

## 7. Saving

```bash
php zlight create:controller Notes
```

Replace the contents of `app/lib/classes/application/controllers/Notes.php`:

```php
<?php
use vilshub\http\Request;

class Notes extends Controller
{
    public function create(){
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
            redirect("/notes/new");
            return;
        }

        $id = $this->loader->loadModel("notes")->add($title, $body);
        redirect("/notes/view/".$id);
    }

    private function text($field){
        $value = Request::data()->fromPost($field);
        return is_string($value) ? trim($value) : ""; //a field can be sent as a list
    }
}
```

Add its route to `http/handlers/api.php`:

```php
Request::post("/api/notes", "Notes@create");
```

## Try it

Start the server with `php zlight shine:@3000` and open `http://localhost:3000/notes`.

1. Choose **New note** and save the empty form. It comes back with a message beside each field.
2. Fill it in and save. You land on the note, and its title is in the browser's tab.
3. Open `/notes/view/999`. The 404 page answers.
4. View the source of two pages: the layout is the same, and only the title plug differs.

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

- Let only members add notes with a [guard plug](../guides/sessions-and-access.md).
- Give one page its own stylesheet with a [socket](../guides/plug-and-socket.md) in the head.
- [Deploy it](../guides/deployment.md).
