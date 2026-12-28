<?php
/**
 * Every page of the site. An address that is not here is a 404. Check the file with: php zlight check:pages
 *
 * routes     name => pattern, content, and when needed: layout, title, guard, data, sections
 * groups     start of an address => the layout, title, guard and sections of every page under it
 * everyPage  section => file, for every page
 * errors     status => file
 *
 * Files are relative to the display folder. A value in a pattern is written ";name" or ";name:expression", and is in $page->params["name"]
 */
return [
  "everyPage" => [
    "head"    => "home/sections/head.php",
    "header"  => "home/sections/header.php",
    "footer"  => "home/sections/footer.php",
    "links"   => false //empty, unless a page fills it
  ],

  "errors" => [
    403 => "error/403.php",
    404 => "error/404.php"
  ],

  "groups" => [
    "/" => ["layout" => "home/layout.php", "title" => "Zion Light"],

    //Every page under /admin, new ones included. Create the guard with: php zlight create:middleware Admin
    // "/admin" => ["layout" => "admin/layout.php", "guard" => "Admin"]
  ],

  "routes" => [
    "home" => [
      "pattern"   => "/",
      "content"   => "home/pages/index.php",
      "sections"  => ["links" => "home/sections/index-links.php"]
    ],
    "login" => [
      "pattern"   => "/login",
      "content"   => "home/pages/login.php",
      "title"     => "Login"
    ],
    "product" => [
      "pattern"   => "/product/;name:[a-zA-Z]+",
      "content"   => "home/pages/product.php",
      "title"     => "Product"
    ],
    "user" => [
      "pattern"   => "/user/;id:[0-9]+",
      "content"   => "home/pages/user.php",
      "title"     => "User"
    ],

    //CSRF::validateToken() redirects here
    "expired" => [
      "pattern"   => "/error/419",
      "layout"    => false,
      "content"   => "error/419.php"
    ],
    //shown to everyone while $app->router->maintenanceMode is true, in app/init.php
    "maintenance" => [
      "pattern"   => "/maintenance",
      "layout"    => false,
      "content"   => "maintenance/page.php"
    ]
  ]
];
?>