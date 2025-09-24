<?php

header('Content-Type: application/json');

$links_file = 'links.json';

$response = ['status' => 'error', 'message' => 'Invalid request.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['order']) && is_array($input['order'])) {
        $new_order_ids = $input['order'];

        if (file_exists($links_file)) {
            $existing_links = json_decode(file_get_contents($links_file), true) ?? [];
            $ordered_links = [];

            // Yeni sıraya göre linkleri yeniden düzenle
            foreach ($new_order_ids as $link_id) {
                foreach ($existing_links as $link) {
                    if ($link['id'] === $link_id) {
                        $ordered_links[] = $link;
                        break;
                    }
                }
            }
            
            // Eksik veya fazla link varsa, mevcut linklerin listesini de dahil et (eğer yeni sıraya dahil edilmemişse)
            // Bu durum, kullanıcı bir linki sildiğinde veya eklediğinde sorun yaşanmaması içindir.
            $existing_link_ids = array_map(function($link) { return $link['id']; }, $existing_links);
            $missing_from_order = array_diff($existing_link_ids, $new_order_ids);
            
            foreach ($existing_links as $link) {
                if (in_array($link['id'], $missing_from_order)) {
                    $ordered_links[] = $link;
                }
            }

            file_put_contents($links_file, json_encode($ordered_links, JSON_PRETTY_PRINT));
            $response = ['status' => 'success', 'message' => 'Link order updated successfully.'];
        } else {
            $response = ['status' => 'error', 'message' => 'links.json not found.'];
        }
    }
}

echo json_encode($response);

?>
