<?php

// Router for `php -S`: answers what it received, for the cURL adapter tests.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$headers = [];
foreach (getallheaders() as $name => $value) {
    $headers[strtolower($name)] = $value;
}

if (str_ends_with($path, '/fail')) {
    http_response_code(422);
    header('Content-Type: application/hal+json');
    header('X-Execution-Id: exe_fail');
    echo json_encode(['status' => 422, 'code' => 'validation_failed', 'title' => 'Unprocessable Entity', 'detail' => 'Validation failed', 'errors' => ['email' => ['Required.']]]);

    return true;
}

if (str_ends_with($path, '/empty')) {
    http_response_code(204);
    header('X-Execution-Id: exe_empty');

    return true;
}

header('Content-Type: application/hal+json');
header('X-Execution-Id: exe_echo');
header('X-RateLimit-Remaining: 9');
echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'headers' => $headers,
    'body' => file_get_contents('php://input'),
]);

return true;
