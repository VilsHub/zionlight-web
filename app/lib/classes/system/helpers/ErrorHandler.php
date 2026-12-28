<?php
  class ErrorHandler
  {
    public static $json = false; //true for an API request, errors are then answered in JSON and not as a page

    public static function listenForErrors(){
      ob_start(); //lets an error replace the output of a handler that failed halfway. To stream, a handler first runs: while(ob_get_level()) ob_end_clean();
      ini_set("zend.exception_ignore_args", "1"); //keeps passwords and other arguments out of the log
      register_shutdown_function([self::class, "handleFatalError"]);
      set_exception_handler([self::class, "handleException"]);
      set_error_handler([self::class, "throwError"], E_USER_NOTICE);
    }

    public static function respond($status, $message, $code = null, $details = []){
      /**
       * Sends an error page, or the JSON body {"error": "...", "code": ...} for an API request, in place of any output so far.
       * It does not end the request, return from the handler after it
       * @param int $code application error code, the HTTP status when not given
       */
      while(ob_get_level() && @ob_end_clean());
      if(!headers_sent()){
        http_response_code($status);
        header("Content-Type: ".(self::$json ? "application/json" : "text/html")."; charset=utf-8");
      }
      if(!self::$json){
        echo self::page($status, $message, $details);
        return;
      }
      echo json_encode(["error" => $message, "code" => $code ?? $status] + $details, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    }

    private static function page($status, $message, $details){
      $text = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, "utf-8");
      $body = "<h1>{$text($status)} | {$text($message)}</h1>";
      if(isset($details["file"])) $body .= "<p>{$text($details["file"])}, line {$text($details["line"])}</p>";
      if(!empty($details["trace"])) $body .= "<pre>{$text(implode("\n", $details["trace"]))}</pre>";
      return "<!DOCTYPE html><html lang='en'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>Error | {$text($status)}</title>"
        ."<style>body{font-family:sans-serif;margin:40px;color:#232535}h1{font-size:20px}pre{overflow:auto;padding:16px;background:#f3f4f6}</style></head><body>{$body}</body></html>";
    }

    private static function showDetails(){
      //Details are shown only when the environment is known to be safe for it
      return in_array($_SERVER["ENVIRONMENT"] ?? "", ["development", "testing"], true);
    }

    private static function serverError($message, $file, $line, $trace = []){
      if(self::showDetails()){
        self::respond(500, $message, null, ["file" => $file, "line" => $line, "trace" => $trace]);
      }else{
        self::respond(500, "Internal server error");
      }
    }

    public static function handleException($exception){
      error_log((string) $exception);
      self::serverError(get_class($exception).": ".$exception->getMessage(), $exception->getFile(), $exception->getLine(), explode("\n", $exception->getTraceAsString()));
    }

    public static function handleFatalError(){
      $error = error_get_last(); //already logged by PHP
      if($error !== null && in_array($error["type"], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)){
        self::serverError($error["message"], $error["file"], $error["line"]);
      }
    }

    public static function throwError($errorNumber, $errorMessage, $file = null, $lineNumber = null){
      //Framework messages carry HTML markup
      $message = trim(html_entity_decode(strip_tags($errorMessage)));
      error_log($message." in ".$file.":".$lineNumber);

      $trace = [];
      foreach(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $step){
        if(isset($step["file"])) $trace[] = $step["file"].":".$step["line"];
      }
      self::serverError($message, $file, $lineNumber, $trace);
      die();
    }
  }
?>