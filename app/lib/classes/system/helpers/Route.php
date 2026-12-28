<?php
 
use vilshub\helpers\Message;
use vilshub\helpers\Get;
use vilshub\helpers\Style;
use Dice\Dice;
use vilshub\http\Request;
use vilshub\validator\Validator;

class Route{
    public static $matched = false; //true once a route has answered the request

    private static function checkRouteType($route){
      if(strpos($route, "{") === FALSE){
        return "static";
      }else{
        return "dynamic";
      }
    }
    private static function dynamicRouteType($dynamicSegment){
      if(preg_match('/[^a-zA-Z0-9]/', $dynamicSegment)){
        return "regex";
      }else{
        return "data";
      }
    }
    private static function parsedData($pattern){
      $parsedPattern = trim($pattern, "{}");
      return $parsedPattern;
    }
    public static function path($uri){ //the query string is not part of the route
      return explode("?", $uri, 2)[0];
    }
    public static function segments($path){
      return explode("/",trim($path, "/"));
    }
    private static function dynamicRouteQuery($route, $uri){
      $data           = [];
      $routeSegments  = self::segments($route);
      $uriSegments    = self::segments($uri);
      if(count($routeSegments) != count($uriSegments)) return ["matched" => false, "data" => []];

      foreach ($routeSegments as $key => $value) {
        if(strpos($value, "{") !== FALSE){ //dynamic segment, data or regEx
          $pattern = self::parsedData($value);
          if(self::dynamicRouteType($pattern) == "regex" && !preg_match("/".$pattern."/", $uriSegments[$key])) return ["matched" => false, "data" => []];
          $data[] = DataParser::inText($uriSegments[$key]);
        }else if($value !== $uriSegments[$key]){
          return ["matched" => false, "data" => []];
        }
      }
      return ["matched" => true, "data" => $data];
    }
    private static function executeCallBack($callBack, $data){
      self::$matched = true;
      if(is_string($callBack)){//create class and call method
        $controllerInfo = explode("@", $callBack);
        $className      = $controllerInfo[0];

        //Exceptions are left to ErrorHandler
        $dice = new Dice;
        $buildClass = $dice->create($className);
        $methodName = $controllerInfo[1];
        call_user_func_array(array($buildClass, $methodName), $data); 
      }else if(is_callable($callBack)){ //execute function
        call_user_func_array($callBack, $data);
      }
    }
    
    public static function validateRoute($route, $handlerOrCm, $for){
      if(self::$matched) return; //the first route that matches answers the request
      $routeType  = self::checkRouteType($route);
      $url        = self::path($_SERVER["REQUEST_URI"]);
      if($routeType == "dynamic"){ 
        $dynamicRouteInfo = self::dynamicRouteQuery($route, $url);
        if($dynamicRouteInfo["matched"]){
          self::executeCallBack($handlerOrCm, $dynamicRouteInfo["data"]);
        }
      }else{
        if(rtrim($url, "/") == rtrim($route, "/")){
          self::executeCallBack($handlerOrCm, []);
        }
      }
    }
}
?>