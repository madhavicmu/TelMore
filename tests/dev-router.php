<?php

// Local PHP development server only; Apache does not use this file.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && ! is_file(__DIR__.'/../public'.$path)) {
    http_response_code(404);
    echo 'Not found';

    return true;
}

return false;
