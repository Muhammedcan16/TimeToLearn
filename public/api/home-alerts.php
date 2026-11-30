<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo json_encode(home_alerts_payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
