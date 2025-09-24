<?php
header('Content-Type: application/json');

$categoriesFile = 'categories.json';
$linksFile = 'links.json';

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$categoryId = $input['id'] ?? '';
$newName = trim($input['name'] ?? '');

if (!file_exists($categoriesFile)) {
    echo json_encode(['status' => 'error', 'message' => 'categories.json not found']);
    exit;
}
$categories = json_decode(file_get_contents($categoriesFile), true) ?? [];

if ($action === 'rename') {
    if ($categoryId === '' || $newName === '') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    $oldName = null;
    foreach ($categories as $i => $cat) {
        if (($cat['id'] ?? '') === $categoryId) {
            $oldName = $categories[$i]['name'];
            $categories[$i]['name'] = $newName;
            break;
        }
    }
    if ($oldName === null) {
        echo json_encode(['status' => 'error', 'message' => 'Category not found']);
        exit;
    }
    // Save categories
    file_put_contents($categoriesFile, json_encode($categories, JSON_PRETTY_PRINT));
    // Propagate to links.json: update category name in all affected links
    if (file_exists($linksFile)) {
        $links = json_decode(file_get_contents($linksFile), true) ?? [];
        foreach ($links as $k => $link) {
            if (($link['category'] ?? '') === $oldName) {
                $links[$k]['category'] = $newName;
            }
        }
        file_put_contents($linksFile, json_encode($links, JSON_PRETTY_PRINT));
    }
    echo json_encode(['status' => 'success']);
    exit;
}

if ($action === 'delete') {
    if ($categoryId === '') {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }
    $oldName = null;
    $categories = array_values(array_filter($categories, function($cat) use ($categoryId, &$oldName) {
        if (($cat['id'] ?? '') === $categoryId) {
            $oldName = $cat['name'];
            return false; // remove
        }
        return true;
    }));
    if ($oldName === null) {
        echo json_encode(['status' => 'error', 'message' => 'Category not found']);
        exit;
    }
    // Save categories
    file_put_contents($categoriesFile, json_encode($categories, JSON_PRETTY_PRINT));
    // Clear category on matching links
    if (file_exists($linksFile)) {
        $links = json_decode(file_get_contents($linksFile), true) ?? [];
        foreach ($links as $k => $link) {
            if (($link['category'] ?? '') === $oldName) {
                $links[$k]['category'] = '';
            }
        }
        file_put_contents($linksFile, json_encode($links, JSON_PRETTY_PRINT));
    }
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Unsupported action']);
