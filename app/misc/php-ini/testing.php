<?php 
error_reporting(-1);
ini_set('display_errors', ErrorHandler::$json ? 0 : 1); //PHP's own messages would break a JSON response
ini_set('log_errors', 1);
?>