<?php
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');

if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}

try {
    $action = init('action');
    log::add('melcloudhome', 'debug', '[AJAX melcloudhome] Action reçue : ' . $action . ' params=' . json_encode($_REQUEST));
    if ($action === 'syncUnits') {
        $resp = melcloudhome::sendToDaemon('/sync', ['push' => false]);
        $units = is_array($resp['units'] ?? null) ? $resp['units'] : [];
        $res = melcloudhome::syncUnitsFromSnapshot($units);
        config::save('cloud_connected', '1', 'melcloudhome');
        config::save('cloud_last_sync', date('Y-m-d H:i:s'), 'melcloudhome');
        config::save('cloud_last_error', '', 'melcloudhome');
        ajax::success([
            'created' => $res['created'],
            'total' => $res['total']
        ]);
    }
    if ($action === 'refreshEq') {
        $eqId = (int) init('eqLogic_id');
        $eq = melcloudhome::byId($eqId);
        if (!is_object($eq)) {
            throw new Exception('Équipement introuvable');
        }
        $found = $eq->refreshFromDaemon();
        config::save('cloud_connected', '1', 'melcloudhome');
        config::save('cloud_last_sync', date('Y-m-d H:i:s'), 'melcloudhome');
        config::save('cloud_last_error', '', 'melcloudhome');
        ajax::success(['found' => $found]);
    }
    throw new Exception('Action inconnue');
} catch (Exception $e) {
    config::save('cloud_connected', '0', 'melcloudhome');
    config::save('cloud_last_error', $e->getMessage(), 'melcloudhome');
    ajax::error(displayException($e), $e->getCode());
}
