<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

function melcloudhome_install() {
    log::add('melcloudhome', 'info', 'Installation du plugin MelcloudHome...');
    melcloudhome_update();
}

function melcloudhome_update() {
    log::add('melcloudhome', 'info', 'Préparation de l\'environnement Python du démon MelcloudHome...');
    $resDir = realpath(dirname(__FILE__) . '/../resources/climaird');
    if (!$resDir || !is_dir($resDir)) {
        throw new Exception('Répertoire resources/climaird introuvable.');
    }
    $venvDir = $resDir . '/venv';
    $reqFile = $resDir . '/requirements.txt';
    $cmd = 'set -e; '
        . 'if [ ! -d ' . escapeshellarg($venvDir) . ' ]; then python3 -m venv ' . escapeshellarg($venvDir) . '; fi; '
        . escapeshellarg($venvDir . '/bin/pip') . ' install --upgrade pip; '
        . escapeshellarg($venvDir . '/bin/pip') . ' install -r ' . escapeshellarg($reqFile);
    $output = [];
    $returnVar = 0;
    exec($cmd . ' 2>&1', $output, $returnVar);
    if ($returnVar !== 0) {
        log::add('melcloudhome', 'error', 'Échec installation dépendances Python : ' . implode("\n", $output));
        throw new Exception('Erreur lors de l\'installation des dépendances Python.');
    }
    exec('chown -R www-data:www-data ' . escapeshellarg($resDir));
    log::add('melcloudhome', 'info', 'Dépendances Python installées avec succès.');
}

function melcloudhome_remove() {
    log::add('melcloudhome', 'info', 'Suppression du plugin MelcloudHome.');
    $resDir = realpath(dirname(__FILE__) . '/../resources/climaird');
    if ($resDir && is_dir($resDir . '/venv')) {
        exec('rm -rf ' . escapeshellarg($resDir . '/venv'));
    }
}
