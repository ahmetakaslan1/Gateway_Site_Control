<?php

if (isset($_POST['link_id'])) {
    $link_id = $_POST['link_id'];
    $links_file = 'links.json';

    if (file_exists($links_file)) {
        $links = json_decode(file_get_contents($links_file), true) ?? [];

        foreach ($links as $key => $link) {
            if ($link['id'] === $link_id) {
                $links[$key]['clicks'] = ($links[$key]['clicks'] ?? 0) + 1;
                file_put_contents($links_file, json_encode($links, JSON_PRETTY_PRINT));
                echo json_encode(['status' => 'success', 'clicks' => $links[$key]['clicks']]);
                exit;
            }
        }
    }
}

echo json_encode(['status' => 'error', 'message' => 'Invalid request or link not found.']);

?>
