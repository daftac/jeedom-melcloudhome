<?php
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

try {
    $apikey = trim((string) (init('apikey') ?: ($_GET['apikey'] ?? ($_POST['apikey'] ?? ''))));
    $validApi = false;
    if ($apikey !== '') {
        if (class_exists('jeedom') && method_exists('jeedom', 'apiAccess')) {
            $validApi = (bool) @jeedom::apiAccess($apikey, 'melcloudhome');
        }
        if (!$validApi && class_exists('config')) {
            $pluginApi = trim((string) config::byKey('api', 'melcloudhome', ''));
            $coreApi = trim((string) config::byKey('api', '', ''));
            if (($pluginApi !== '' && hash_equals($pluginApi, $apikey)) || ($coreApi !== '' && hash_equals($coreApi, $apikey))) {
                $validApi = true;
            }
        }
    }

    if (!$validApi) {
        echo 'Clef API invalide';
        http_response_code(403);
        die();
    }

    log::add('melcloudhome', 'debug', '[CALLBACK jeeMelcloudHome] Réception requête callback depuis le démon');
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data) || !isset($data['units']) || !is_array($data['units'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Payload JSON invalide']);
        die();
    }

    config::save('cloud_connected', '1', 'melcloudhome');
    config::save('cloud_last_sync', date('Y-m-d H:i:s'), 'melcloudhome');
    config::save('cloud_last_error', '', 'melcloudhome');
    config::save('last_snapshot_json', json_encode($data['units']), 'melcloudhome');

    log::add('melcloudhome', 'debug', '[CALLBACK jeeMelcloudHome] JSON valide (' . count($data['units']) . ' unité(s)), lancement syncUnitsFromSnapshot');
    $syncResult = melcloudhome::syncUnitsFromSnapshot($data['units']);
    log::add('melcloudhome', 'debug', '[CALLBACK jeeMelcloudHome] Résultat synchro : ' . json_encode($syncResult));

    echo json_encode(['ok' => true, 'sync' => $syncResult]);
} catch (Throwable $e) {
    log::add('melcloudhome', 'error', 'Erreur jeeMelcloudHome.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
