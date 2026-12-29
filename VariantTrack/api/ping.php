<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/external.php';
require_api();
@set_time_limit(60);
json_out(['ok' => true, 'services' => ping_services()]);
