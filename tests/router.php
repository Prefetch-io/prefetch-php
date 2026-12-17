<?php
header('Content-Type: application/json');
if ($_SERVER['HTTP_X_API_KEY'] !== 'test') {
    http_response_code(401);
    exit('{}');
}
if ($_SERVER['REQUEST_URI'] === '/search') {
    http_response_code(429);
    exit('{"error":"slow down","retryable":true}');
}
echo json_encode([
    'route' => $_SERVER['REQUEST_METHOD'] . ' ' . $_SERVER['REQUEST_URI'],
    'body' => json_decode(file_get_contents('php://input'), true),
]);
