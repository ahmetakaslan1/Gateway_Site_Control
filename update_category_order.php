<?php
session_start();

header('Content-Type: application/json');

// Check if user is logged in (basic security)
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$categories_file = 'categories.json';

// Read the raw POST data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input.']);
    exit;
}

$new_category_ids = $data['category_ids'] ?? [];

if (empty($new_category_ids)) {
    echo json_encode(['status' => 'error', 'message' => 'No category IDs provided.']);
    exit;
}

// Read existing categories
$existing_categories = json_decode(file_get_contents($categories_file), true) ?? [];

// Create a map for quick lookup of existing categories by ID
$category_map = [];
foreach ($existing_categories as $cat) {
    $category_map[$cat['id']] = $cat;
}

$updated_categories = [];
foreach ($new_category_ids as $id) {
    if (isset($category_map[$id])) {
        $updated_categories[] = $category_map[$id];
    }
}

// If some categories were not in the new order (e.g., newly added by another user, or an error), append them to the end
foreach ($existing_categories as $cat) {
    $found = false;
    foreach ($updated_categories as $updated_cat) {
        if ($updated_cat['id'] === $cat['id']) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        $updated_categories[] = $cat;
    }
}


// Save the updated categories back to the file
if (file_put_contents($categories_file, json_encode($updated_categories, JSON_PRETTY_PRINT)) !== false) {
    echo json_encode(['status' => 'success', 'message' => 'Category order updated successfully!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save category order.']);
}

?>
