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
setupTesting($config);
setupLogging($config->logFile); //so that a mistake in the files below is logged too

//System applications
$systemAppsHandler = require_once(dirname(__DIR__)."/config/applications.php");

//Decides how errors are answered: JSON for an API request, a page for any other
ErrorHandler::$json = Request::isForApplication($systemAppsHandler->ids)
  ? Request::isFor("api", $systemAppsHandler->{Request::$id}->apiId, 2)
  : Request::isFor("api", $config->apiId, 1);

//Instantiate App
$app          = new App(new Loader, new Router($config), $config);

//Configure application router
$app->router->maintenanceMode  = false;
$app->router->maintenanceURL   = "/maintenance"; //a route of http/routes/pages.php

$app->boot(new FileSystem($config->envFile));

//A HEAD request is a GET whose body is not sent
if(Request::$method == "HEAD") Request::$method = "GET";

//API responses are JSON by default, a handler may send its own Content-Type
if(ErrorHandler::$json) header("Content-Type: application/json; charset=utf-8");

//Pages
$app->router->load($config->pagesFile, $config->displayDir);
$systemApp = Request::isForApplication($systemAppsHandler->ids) ? $systemAppsHandler->{Request::$id} : null;
if(isset($systemApp->routeFiles->pages)) $app->router->load($systemApp->routeFiles->pages, $systemApp->displayDir);

if(!ErrorHandler::$json){
  $app->router->show();
}else{
  require_once($systemApp !== null ? $systemApp->routeFiles->apiHandler : dirname(__DIR__)."/http/handlers/api.php");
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