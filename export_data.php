<?php

session_start();

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Redirect to login page or show an error
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['status' => 'error', 'message' => 'Access Denied. Please log in.']);
    exit;
}

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="gateway_data_' . date('Y-m-d_H-i-s') . '.json"');

$links_file = 'links.json';
$categories_file = 'categories.json';

$data = [
    'links' => [],
    'categories' => [],
];

if (file_exists($links_file)) {
    $data['links'] = json_decode(file_get_contents($links_file), true) ?? [];
}

if (file_exists($categories_file)) {
    $data['categories'] = json_decode(file_get_contents($categories_file), true) ?? [];
}

echo json_encode($data, JSON_PRETTY_PRINT);

exit;

?>
