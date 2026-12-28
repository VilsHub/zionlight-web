<?php
namespace vilshub\router;

use \Error;

/**
 * The page being shown. It is $page in every display file, guard and data function
 */
class Page
{
  public $title;          //print it with htmlspecialchars()
  public $data   = [];    //what the route's data function returned
  public $name;           //the route's name in the pages file
  public $params;         //the values in the address, by name. They come from the visitor
  public $query;          //the query string

  private $router;
  private $settings;

  function __construct($router, $name, $settings, $params, $query){
    $this->router   = $router;
    $this->name     = $name;
    $this->settings = $settings;
    $this->title    = $settings["title"];
    $this->params   = $params;
    $this->query    = $query;
  }

  public function open(){
    foreach($this->settings["guard"] as $guard){
      //Only true lets the visitor in. A guard that forgets to answer keeps the page closed
      if($this->run($guard, "guard") !== true) $this->showError(403);
    }

    if($this->settings["data"] !== null){
      $data = $this->run($this->settings["data"], "data");
      if($data !== null && !is_array($data)) $this->router->fail("has a data function for '{$this->name}' that does not return a list");
      $this->data = $data ?? [];
    }

    if($this->settings["layout"] === null){
      $this->content();
    }else{
      Router::includeFile($this->router->path($this->settings["layout"]), $this);
    }
  }

  public function content(){
    Router::includeFile($this->router->path($this->settings["content"]), $this);
  }

  public function section($name){
    foreach($this->router->sectionFiles($this->settings, $name) as $file) Router::includeFile($file, $this);
  }

  public function url($name, $values = [], $query = []){
    return $this->router->url($name, $values, $query);
  }

  public function showError($status){
    $this->router->showError($status);
  }

  private function run($handler, $kind){
    global $app;
    if($handler instanceof \Closure) return $handler($this, $app);

    [$class, $method] = Router::handler($handler);
    $object = $kind == "guard" ? $app->loader->loadMiddleware($class) : (new \Dice\Dice)->create($class);
    if(!is_callable([$object, $method])) throw new Error("{$class} has no method {$method}() to use as the {$kind} of the page '{$this->name}'");
    return $object->$method($this);
  }
}
?>
