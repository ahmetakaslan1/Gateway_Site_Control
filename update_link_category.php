<?php
header('Content-Type: application/json');

$linksFile = 'links.json';
$input = json_decode(file_get_contents('php://input'), true);
$linkId = $input['id'] ?? '';
$newCategory = trim($input['category'] ?? '');

if ($linkId === '') {
    echo json_encode(['status' => 'error', 'message' => 'Missing id']);
    exit;
}

if (!file_exists($linksFile)) {
    echo json_encode(['status' => 'error', 'message' => 'links.json not found']);
    exit;
}

$links = json_decode(file_get_contents($linksFile), true) ?? [];
$updated = false;
foreach ($links as $k => $link) {
    if (($link['id'] ?? '') === $linkId) {
        $links[$k]['category'] = $newCategory;
        $updated = true;
        break;
    }
}

if ($updated) {
    file_put_contents($linksFile, json_encode($links, JSON_PRETTY_PRINT));
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Link not found']);
}
