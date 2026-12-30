<?php

require dirname(__DIR__).'/common.php';
require dirname(__DIR__).'/extensions.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        $out = ['error' => 'GET required'];
    } else {
        $out = extended_generate($_GET['mode'] ?? null, $_GET['word'] ?? null, $_GET['class'] ?? null);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    $out = ['error' => $e->getMessage()];
} catch (Throwable $e) {
    http_response_code(500);
    $out = ['error' => 'Generation failed'];
}
echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
