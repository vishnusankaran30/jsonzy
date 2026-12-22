<?php

declare(strict_types=1);

use Jsonzy\Api;

require __DIR__ . '/../src/autoload.php';

[$status, $type, $body] = Api::handle($_SERVER['REQUEST_METHOD'] ?? 'GET', (string) file_get_contents('php://input'), $_GET);

http_response_code($status);
header("Content-Type: $type");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if ($status === 405) {
    header('Allow: POST');
}
echo $body;
