<?php

// Runs the app from the project root while public/ stays private.
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';
$_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];

chdir(__DIR__.'/public');

require __DIR__.'/public/index.php';
