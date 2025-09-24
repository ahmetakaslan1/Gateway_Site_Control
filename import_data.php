<?php

session_start();

// Check if user is logged in (optional, but good practice for admin actions)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // header('Location: admin.php'); // Redirect to login
    // exit;
}

header('Content-Type: application/json');

$links_file = 'links.json';
$categories_file = 'categories.json';

$response = ['status' => 'error', 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $file = $_FILES['import_file'];

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $response['message'] = 'File upload error: ' . $file['error'];
        echo json_encode($response);
        exit;
    }

    // Check file type (optional but recommended)
    if ($file['type'] !== 'application/json') {
        $response['message'] = 'Invalid file type. Only JSON files are allowed.';
        echo json_encode($response);
        exit;
    }

    $json_content = file_get_contents($file['tmp_name']);
    $imported_data = json_decode($json_content, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $response['message'] = 'Invalid JSON format: ' . json_last_error_msg();
        echo json_encode($response);
        exit;
    }

    // Process imported data
    if (isset($imported_data['links']) && is_array($imported_data['links'])) {
        file_put_contents($links_file, json_encode($imported_data['links'], JSON_PRETTY_PRINT));
        $response['links_updated'] = count($imported_data['links']);
    }

    if (isset($imported_data['categories']) && is_array($imported_data['categories'])) {
        file_put_contents($categories_file, json_encode($imported_data['categories'], JSON_PRETTY_PRINT));
        $response['categories_updated'] = count($imported_data['categories']);
    }

    $response['status'] = 'success';
    $response['message'] = 'Data imported successfully!';
}

echo json_encode($response);

exit;

?>
