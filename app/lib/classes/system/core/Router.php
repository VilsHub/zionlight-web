<?php
namespace vilshub\router;

use \ErrorHandler;
use \Error;
use \Route;

/**
 * Opens the page of an address. The pages are listed in one file, http/routes/pages.php
 */
class Router
{
  const FILE_KEYS   = ["everyPage", "errors", "groups", "routes"];
  const GROUP_KEYS  = ["layout", "title", "guard", "sections"];
  const ROUTE_KEYS  = ["pattern", "layout", "content", "title", "guard", "data", "sections"];

  public $maintenanceMode = false;
  public $maintenanceURL  = "/maintenance";

  private $config;
  private $file       = "";   //the pages file in use, named in error messages
  private $displayDir = "";
  private $pages      = [];
  private $errors     = [];   //status => file, with its full path
  private $page       = null; //the page being shown

  function __construct($config){
    $this->config = $config;
  }

  public function __get($name){
    if($name == "page") return $this->page;
    trigger_error("Unknown property Router->{$name}", E_USER_WARNING);
    return null;
  }

  public function load($file, $displayDir){
    /**
     * Reads a pages file. A system application loads its own after the one of the site, whose error pages it keeps
     * for each status it has none for
     */
    if(!is_file($file)) throw new Error("The pages file {$file} does not exist");
    $config = $this->config;
    $pages  = require($file);

    $this->file       = $file;
    $this->displayDir = rtrim($displayDir, "/\\");
    if(!is_array($pages)) $this->fail("must return an array");
    $this->checkKeys($pages, self::FILE_KEYS, "the file");
    $this->pages = $pages + array_fill_keys(self::FILE_KEYS, []);
    foreach(self::FILE_KEYS as $key){
      if(!is_array($this->pages[$key])) $this->fail("needs a list for '{$key}'");
    }
    $this->checkSections($this->pages["everyPage"], "everyPage");
    foreach($this->pages["groups"] as $prefix => $group){
      $prefix = (string) $prefix;
      if($prefix === "" || $prefix[0] != "/" || strpos($prefix, ";") !== false) $this->fail("has the group '{$prefix}'. A group is the start of an address, such as '/admin', without values");
      if(!is_array($group)) $this->fail("needs a list for the group '{$prefix}'");
      $this->checkKeys($group, self::GROUP_KEYS, "the group '{$prefix}'");
      if(isset($group["sections"])) $this->checkSections($group["sections"], "the sections of the group '{$prefix}'");
    }
    foreach($this->pages["errors"] as $status => $path) $this->errors[(int) $status] = $this->path($path);
  }

  public function show(){
    $path = Route::path($_SERVER["REQUEST_URI"]);

    if($this->maintenanceMode && rtrim($path, "/") != rtrim($this->maintenanceURL, "/")){
      redirectAndExit($this->maintenanceURL);
    }

    $found = $this->find($path);
    if($found === null) $this->showError(404);

    parse_str((string) parse_url("http://x".$_SERVER["REQUEST_URI"], PHP_URL_QUERY), $query);
    $this->page = new Page($this, $found["name"], $found["settings"], $found["params"], $query);
    $this->page->open();
  }

  public function find($path){
    /**
     * @return array|null the name, settings and values of the route that fits the address
     */
    $segments = self::segments($path);
    if($segments === null) return null;

    $withValues = [];
    foreach($this->pages["routes"] as $name => $route){
      $pattern = $this->pattern($name, $route);
      if(strpos($pattern, "/;") !== false){
        $withValues[$name] = $pattern;
      }else if(self::split($pattern) === $segments){
        return ["name" => $name, "settings" => $this->settings($name, $segments), "params" => []];
      }
    }

    //An address written out in full goes before a pattern that would also take it
    foreach($withValues as $name => $pattern){
      $params = $this->match($name, self::split($pattern), $segments);
      if($params !== null) return ["name" => $name, "settings" => $this->settings($name, $segments), "params" => $params];
    }
    return null;
  }

  public function url($name, $values = [], $query = []){
    if(!isset($this->pages["routes"][$name])) $this->fail("has no route '{$name}' to make an address for");
    $parts = [];
    foreach(self::split($this->pattern($name, $this->pages["routes"][$name])) as $part){
      if($part !== "" && $part[0] == ";"){
        [$key, $expression] = self::value($part);
        $value = $values[$key] ?? null;
        if(!is_scalar($value) || (string) $value === "") $this->fail("needs the value '{$key}' to make an address for the route '{$name}'");
        if(!$this->fits($name, $expression, (string) $value)) $this->fail("has the route '{$name}', whose value '{$key}' does not fit its pattern");
        $part = (string) $value;
      }
      $parts[] = rawurlencode($part);
    }
    return "/".implode("/", $parts).($query ? "?".http_build_query($query) : "");
  }

  public function showError($status){
    /**
     * Shows the error page of a status in place of what was printed so far, and ends the request
     */
    $status = (int) $status;
    if(ErrorHandler::$json || !isset($this->errors[$status]) || !is_file($this->errors[$status])){
      ErrorHandler::respond($status, [403 => "Access denied", 404 => "Not found", 429 => "Too many requests"][$status] ?? "Error");
      exit;
    }
    while(ob_get_level() && @ob_end_clean());
    if(!headers_sent()) http_response_code($status);
    self::includeFile($this->errors[$status], $this->page);
    exit;
  }

  public function sectionFiles($settings, $name){
    /**
     * @return array the files of a section, none when this page leaves it empty
     */
    if(array_key_exists($name, $settings["sections"])){
      $files = $settings["sections"][$name];
      if($files === null || $files === false) return [];
      return array_map([$this, "path"], array_values((array) $files));
    }

    //Empty here. A name found nowhere in the file is a spelling mistake
    foreach(array_merge([["sections" => $this->pages["everyPage"]]], $this->pages["groups"], $this->pages["routes"]) as $holder){
      if(array_key_exists($name, $holder["sections"] ?? [])) return [];
    }
    trigger_error("The section '{$name}' is not in {$this->file}, nothing was printed", E_USER_WARNING);
    return [];
  }

  public function path($file){
    if(!is_string($file) || $file === "") $this->fail("needs a file name where it has ".gettype($file));
    return $this->displayDir."/".ltrim($file, "/");
  }

  public function fail($message){
    throw new Error("{$this->file} {$message}");
  }

  public static function includeFile($file, $page){
    //A function of its own, so that a display file sees these variables only
    if(!is_file($file)) throw new Error("The display file {$file} does not exist");
    (static function() use ($file, $page){
      global $app, $systemApp;
      include($file);
    })();
  }

  public function check(){
    /**
     * Reads every route, not only the one of an address. Used by php zlight check:pages
     * @return array [["name", "pattern", "content", "guards", "problems"], ...]
     */
    $list = []; $seen = [];
    foreach($this->pages["routes"] as $name => $route){
      $row = ["name" => $name, "pattern" => "", "content" => "", "guards" => [], "problems" => []];
      try {
        $row["pattern"] = $this->pattern($name, $route);
        $segments = self::split($row["pattern"]);
        $shape = [];
        foreach($segments as $part){
          if($part !== "" && $part[0] == ";"){
            [$key, $expression] = self::value($part);
            $this->fits($name, $expression, "");
            $shape[] = ";".$expression;
          }else{
            $shape[] = $part;
          }
        }
        $shape = implode("/", $shape);
        if(isset($seen[$shape])) $row["problems"][] = "is never reached, '{$seen[$shape]}' takes the same addresses";
        $seen[$shape] = $seen[$shape] ?? $name;

        $settings = $this->settings($name, $segments);
        $row["content"] = $settings["content"];
        foreach($settings["guard"] as $guard){
          $row["guards"][] = is_string($guard) ? $guard : "a function";
          if(!is_string($guard)) continue;
          [$class, $method] = self::handler($guard);
          $file = $this->config->middlewaresDir."/".ucwords($class).".php";
          if(!is_file($file)){
            $row["problems"][] = "the guard {$guard} has no file {$file}";
          }else{
            require_once($file); //as the loader does
            if(!method_exists($class, $method)) $row["problems"][] = "the guard {$guard} has no method {$method}()";
          }
        }
        if(is_string($settings["data"])){
          [$class, $method] = self::handler($settings["data"]);
          if(!class_exists($class) || !method_exists($class, $method)) $row["problems"][] = "the data {$settings["data"]} is not a method of a class";
        }
        $files = [$settings["content"], $settings["layout"]];
        foreach($settings["sections"] as $section) $files = array_merge($files, array_values((array) $section));
        foreach($files as $file){
          if($file !== null && $file !== false && !is_file($this->path($file))) $row["problems"][] = "the file display/{$file} does not exist";
        }
      }catch(\Throwable $problem){
        $row["problems"][] = $problem->getMessage();
      }
      $list[] = $row;
    }
    foreach($this->errors as $status => $file){
      if(!is_file($file)) $list[] = ["name" => "errors", "pattern" => (string) $status, "content" => "", "guards" => [], "problems" => ["the file {$file} does not exist"]];
    }
    return $list;
  }

  private function settings($name, $segments){
    /**
     * What the route says, on top of what its groups say, on top of everyPage. Groups are found by the address and
     * not by where the route is written, so no page under a guarded address can miss the guard.
     */
    $route    = $this->pages["routes"][$name];
    $settings = ["layout" => null, "title" => "", "guard" => [], "sections" => $this->pages["everyPage"]];

    $groups = [];
    $lower  = array_map("strtolower", $segments); //in any letter case, a guard may cover more but never less
    foreach($this->pages["groups"] as $prefix => $group){
      $start = array_map("strtolower", self::split($prefix));
      if(array_slice($lower, 0, count($start)) === $start) $groups[] = [count($start), $group];
    }
    usort($groups, fn($a, $b) => $a[0] <=> $b[0]); //the longest address last, it is the most exact

    foreach([...array_column($groups, 1), $route] as $level){
      if(array_key_exists("guard", $level)){
        if($level["guard"] === false){
          $settings["guard"] = [];
        }else{
          $guards = is_array($level["guard"]) ? array_values($level["guard"]) : [$level["guard"]];
          if(!$guards) $this->fail("has an empty guard for '{$name}'. Write false to leave a page open");
          foreach($guards as $guard) $this->checkHandler($guard, "guard", $name);
          $settings["guard"] = array_merge($settings["guard"], $guards);
        }
      }
      if(array_key_exists("layout", $level)) $settings["layout"] = $level["layout"] === false ? null : $level["layout"];
      if(isset($level["title"])) $settings["title"] = $level["title"];
      if(isset($level["sections"])){
        $this->checkSections($level["sections"], "the sections of '{$name}'");
        $settings["sections"] = array_merge($settings["sections"], $level["sections"]);
      }
    }

    if(!isset($route["content"])) $this->fail("has no content for the route '{$name}'");
    if(isset($route["data"])) $this->checkHandler($route["data"], "data", $name);
    return $settings + ["content" => $route["content"], "data" => $route["data"] ?? null];
  }

  private function pattern($name, $route){
    if(!is_array($route)) $this->fail("needs a list for the route '{$name}'");
    $this->checkKeys($route, self::ROUTE_KEYS, "the route '{$name}'");
    $pattern = $route["pattern"] ?? null;
    if(!is_string($pattern) || $pattern === "" || $pattern[0] != "/") $this->fail("needs a pattern that starts with / for the route '{$name}'");
    return $pattern;
  }

  private function match($name, $parts, $segments){
    if(count($parts) != count($segments)) return null;
    $params = [];
    foreach($parts as $i => $part){
      if($part !== "" && $part[0] == ";"){
        [$key, $expression] = self::value($part);
        if($segments[$i] === "" || !$this->fits($name, $expression, $segments[$i])) return null;
        $params[$key] = $segments[$i];
      }else if($part !== $segments[$i]){
        return null;
      }
    }
    return $params;
  }

  private function fits($name, $expression, $value){
    if($expression === null) return true;
    //The whole value has to fit, so [0-9]+ does not take abc1
    $result = @preg_match("~^(?:".str_replace("~", "\\~", $expression).")$~Du", $value);
    if($result === false) $this->fail("has an expression that is not valid in the route '{$name}': {$expression}");
    return $result === 1;
  }

  private function checkHandler($handler, $key, $name){
    if($handler instanceof \Closure) return;
    if(is_string($handler) && preg_match('/^[A-Za-z_]\w*(@[A-Za-z_]\w*)?$/D', $handler) && ($key == "guard" || strpos($handler, "@"))) return;
    $this->fail("has a {$key} for '{$name}' that is not a function or a name such as 'Class@method'");
  }

  private function checkKeys($list, $allowed, $place){
    foreach(array_keys($list) as $key){
      if(!in_array($key, $allowed, true)) $this->fail("has an unknown key '{$key}' in {$place}. It can hold: ".implode(", ", $allowed));
    }
  }

  public static function handler($name){
    //"Member@only", or "Member" for its method handle()
    return explode("@", $name) + [1 => "handle"];
  }

  private static function value($part){
    //";id:[0-9]+" is the value id, with its expression
    $value = explode(":", substr($part, 1), 2);
    return [$value[0], $value[1] ?? null];
  }

  private function checkSections($sections, $place){
    if(!is_array($sections)) $this->fail("needs a list for {$place}");
    foreach($sections as $name => $files){
      //A guard written among the sections would protect nothing
      if(in_array($name, self::ROUTE_KEYS, true)) $this->fail("has '{$name}' in {$place}, where only sections go. To set it for every page, use the group '/'");
      foreach(is_array($files) ? $files : [$files] as $file){
        if(is_string($file) ? pathinfo($file, PATHINFO_EXTENSION) === "" : (is_array($files) || ($file !== false && $file !== null))) $this->fail("needs a file such as 'home/sections/header.php', a list of files or false for '{$name}' in {$place}");
      }
    }
  }

  private static function split($pattern){
    $pattern = trim($pattern, "/");
    return $pattern === "" ? [] : explode("/", $pattern);
  }

  private static function segments($path){
    //Decoded once here, so that patterns and groups read the address the same way
    $segments = array_map("rawurldecode", self::split($path));
    foreach($segments as $segment){
      if(!preg_match("//u", $segment) || strpos($segment, "\0") !== false) return null;
    }
    return $segments;
  }
}
?>
