<?php
use vilshub\http\Request;
use vilshub\router\Router;

//Load required files
require_once(dirname(__DIR__)."/app/lib/vendor/autoload.php");

//register error handler
ErrorHandler::listenForErrors();
ErrorHandler::$json = Request::isFor("api", "api", 1); //for an error in the files below, set again once they are loaded

//Load config files
$config       = require_once(dirname(__DIR__)."/config/app.php");
setupLogging($config->logFile); //so that a mistake in the files below is logged too
$routes       = require_once(dirname(__DIR__)."/http/routes/content.php");
$socketFiles  = require_once(dirname(__DIR__)."/http/routes/socket.php");



//System applications
$systemAppsHandler = require_once(dirname(__DIR__)."/config/applications.php");

//Decides how errors are answered: JSON for an API request, a page for any other
ErrorHandler::$json = Request::isForApplication($systemAppsHandler->ids)
  ? Request::isFor("api", $systemAppsHandler->{Request::$id}->apiId, 2)
  : Request::isFor("api", $config->apiId, 1);

//Instantiate App
$app          = new App(new Loader, new Router($routes, $socketFiles, $config), $config);

//Configure application router
$app->router->defaultBaseFile  = "index.php";
$app->router->error404File     = $app->getDisplayFile("error", "/root/404.php");
$app->router->error404URL      = "/error/404";
$app->router->maintenanceURL   = "/maintenance";
$app->router->maintenanceMode  = false;
$app->router->dynamicRoute     = true;
$app->router->maskExtension    = ".java";
$app->router->useWordSeperator = true;
$app->router->wordSeperator    = "-";

$app->boot(new FileSystem($config->envFile));

//A HEAD request is a GET whose body is not sent
if(Request::$method == "HEAD") Request::$method = "GET";

//API responses are JSON by default, a handler may send its own Content-Type
if(ErrorHandler::$json) header("Content-Type: application/json; charset=utf-8");

if(Request::isForApplication($systemAppsHandler->ids)){ //application
  
  $systemApp    = $systemAppsHandler->{Request::$id};
  $webHandler   = $systemApp->routeFiles->webHandler;
  $apiHandler   = $systemApp->routeFiles->apiHandler;
  
  if(!ErrorHandler::$json){
    require_once($webHandler);
  }else{
    require_once($apiHandler);
  }


}else{ //system

  if(!ErrorHandler::$json){
    require_once(dirname(__DIR__)."/http/handlers/web.php");
  }else{
    require_once(dirname(__DIR__)."/http/handlers/api.php");
  }
  
}

//No route answered the API request
if(ErrorHandler::$json && !Route::$matched){
  if(Request::$method == "OPTIONS"){ //CORS preflight, headers are set by the application
    http_response_code(204);
  }else{
    ErrorHandler::respond(404, "Route not found");
  }
}
?>