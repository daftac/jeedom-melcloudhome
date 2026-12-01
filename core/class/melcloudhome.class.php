<?php
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';

class melcloudhome extends eqLogic {
    public static function isEnglish() {
        $lang = strtolower((string) config::byKey('language', 'core', 'fr_FR'));
        return strpos($lang, 'en') === 0;
    }

    public static function tr($fr, $en) {
        return self::isEnglish() ? $en : $fr;
    }

    public static function getDaemonPort() {
        $port = (int) config::byKey('daemon_port', 'melcloudhome', 55089);
        return $port > 0 ? $port : 55089;
    }

    public static function getTokenFilePath() {
        $resDir = realpath(dirname(__FILE__) . '/../../resources/climaird');
        return ($resDir ?: (dirname(__FILE__) . '/../../resources/climaird')) . '/token_state.json';
    }

    public static function slugifySettingKey($key) {
        $s = strtolower(trim((string) $key));
        $s = preg_replace('/[^a-z0-9]+/', '_', $s);
        $s = trim($s, '_');
        return 'ext_' . ($s !== '' ? $s : 'param');
    }

    public static function humanizeSettingKey($key) {
        $s = preg_replace('/([a-z])([A-Z])/', '$1 $2', (string) $key);
        $s = str_replace(['_', '-'], ' ', $s);
        $s = preg_replace('/\b(direction|directions)\b/i', '', $s);
        $s = preg_replace('/\s+/', ' ', trim($s));
        $s = ucwords(strtolower($s));
        return str_ireplace('vane', 'Volet', $s);
    }

    public static function normalizeOperationModeKey($rawValue) {
        $v = strtolower(trim((string) $rawValue));
        $map = [
            'auto' => 'Automatic',
            'automatic' => 'Automatic',
            'cool' => 'Cool',
            'froid' => 'Cool',
            'heat' => 'Heat',
            'chaud' => 'Heat',
            'dry' => 'Dry',
            'deshumidification' => 'Dry',
            'déshumidification' => 'Dry',
            'fan' => 'Fan',
            'ventilation' => 'Fan',
        ];
        return $map[$v] ?? 'Automatic';
    }

    public static function normalizeFanSpeedKey($rawValue) {
        $v = strtolower(trim((string) $rawValue));
        $map = [
            'off' => 'Off',
            '0' => 'Off',
            'silencieux' => 'Off',
            'silent' => 'Off',
            'auto' => 'Auto',
            'one' => 'One',
            '1' => 'One',
            'two' => 'Two',
            '2' => 'Two',
            'three' => 'Three',
            '3' => 'Three',
            'four' => 'Four',
            '4' => 'Four',
            'five' => 'Five',
            '5' => 'Five',
        ];
        return $map[$v] ?? 'Auto';
    }

    public static function normalizeVaneHorizontalKey($rawValue) {
        $v = strtolower(trim((string) $rawValue));
        $map = [
            'auto' => 'Auto',
            'automatic' => 'Auto',
            'swing' => 'Swing',
            'balayage' => 'Swing',
            'left' => 'Left',
            'gauche' => 'Left',
            'leftcentre' => 'LeftCentre',
            'left_centre' => 'LeftCentre',
            'left center' => 'LeftCentre',
            'centre gauche' => 'LeftCentre',
            'centre' => 'Centre',
            'center' => 'Centre',
            'rightcentre' => 'RightCentre',
            'right_centre' => 'RightCentre',
            'right center' => 'RightCentre',
            'centre droit' => 'RightCentre',
            'right' => 'Right',
            'droite' => 'Right',
            'stop' => 'Auto',
            'stopped' => 'Auto',
            'arret' => 'Auto',
            'arrêt' => 'Auto',
        ];
        return $map[$v] ?? 'Auto';
    }

    public static function normalizeVaneVerticalKey($rawValue) {
        $v = strtolower(trim((string) $rawValue));
        $map = [
            'auto' => 'Auto',
            'automatic' => 'Auto',
            'swing' => 'Swing',
            'balayage' => 'Swing',
            'one' => 'One',
            '1' => 'One',
            'position 1' => 'One',
            'two' => 'Two',
            '2' => 'Two',
            'position 2' => 'Two',
            'three' => 'Three',
            '3' => 'Three',
            'position 3' => 'Three',
            'four' => 'Four',
            '4' => 'Four',
            'position 4' => 'Four',
            'five' => 'Five',
            '5' => 'Five',
            'position 5' => 'Five',
            'stop' => 'Auto',
            'stopped' => 'Auto',
            'arret' => 'Auto',
            'arrêt' => 'Auto',
        ];
        return $map[$v] ?? 'Auto';
    }

    public function toHtml($_version = 'dashboard') {
        if ($_version === 'dashboard') {
            $this->setDisplay('template', 'melcloudhome_eq');
        }
        return parent::toHtml($_version);
    }

    private function findCmdByNameCaseInsensitive($name) {
        $target = mb_strtolower(trim((string) $name), 'UTF-8');
        if ($target === '') {
            return null;
        }
        foreach ($this->getCmd() as $existing) {
            if (is_object($existing) && mb_strtolower(trim((string) $existing->getName()), 'UTF-8') === $target) {
                return $existing;
            }
        }
        return null;
    }

    private function findOrCreateCmd($logicalId, $name, $type, $subType) {
        $cmd = $this->getCmd(null, $logicalId);
        if (!is_object($cmd)) {
            $byName = $this->findCmdByNameCaseInsensitive($name);
            if (is_object($byName)) {
                $cmd = $byName;
                $cmd->setLogicalId($logicalId);
            }
        }
        if (!is_object($cmd)) {
            $cmd = new melcloudhomeCmd();
            $cmd->setLogicalId($logicalId);
            $cmd->setEqLogic_id($this->getId());
            $cmd->setName($name);
        }
        $cmd->setType($type);
        $cmd->setSubType($subType);
        return $cmd;
    }

    private function syncSelectCmdValue($selectLogicalId, $rawValue) {
        $selectCmd = $this->getCmd(null, $selectLogicalId);
        if (!is_object($selectCmd)) {
            return;
        }
        $listValue = (string) $selectCmd->getConfiguration('listValue', '');
        $defaultKey = '';
        $validKeys = [];
        foreach (explode(';', $listValue) as $pair) {
            $parts = explode('|', $pair, 2);
            $k = trim($parts[0] ?? '');
            $lbl = trim($parts[1] ?? $k);
            if ($k === '') {
                continue;
            }
            if ($defaultKey === '') {
                $defaultKey = $k;
            }
            $validKeys[] = ['key' => $k, 'label' => $lbl];
        }

        $val = trim((string) $rawValue);
        if ($selectLogicalId === 'set_operation_mode_cmd') {
            $val = self::normalizeOperationModeKey($val);
        } elseif ($selectLogicalId === 'set_fan_speed_cmd') {
            $val = self::normalizeFanSpeedKey($val);
        } elseif ($selectLogicalId === 'set_vane_horizontal_cmd') {
            $val = self::normalizeVaneHorizontalKey($val);
        } elseif ($selectLogicalId === 'set_vane_vertical_cmd') {
            $val = self::normalizeVaneVerticalKey($val);
        }

        $matchedKey = $defaultKey;
        foreach ($validKeys as $item) {
            if (strcasecmp($item['key'], $val) === 0 || strcasecmp($item['label'], $val) === 0) {
                $matchedKey = $item['key'];
                break;
            }
        }
        if ($matchedKey !== '') {
            $selectCmd->event($matchedKey);
        }
    }

    public function refreshFromDaemon() {
        log::add('melcloudhome', 'debug', '[ÉTAPE refreshFromDaemon] Demande rafraîchissement eqLogic_id=' . $this->getId() . ' unit_id=' . $this->getConfiguration('unit_id', ''));
        $unitId = trim((string) $this->getConfiguration('unit_id', ''));
        $resp = self::sendToDaemon('/sync', ['push' => false]);
        $units = is_array($resp['units'] ?? null) ? $resp['units'] : [];
        if (!empty($units)) {
            config::save('last_snapshot_json', json_encode($units), 'melcloudhome');
        }
        foreach ($units as $unit) {
            if (!is_array($unit)) {
                continue;
            }
            $uid = trim((string) ($unit['id'] ?? ''));
            if ($unitId === '' || $uid === $unitId) {
                $this->applyUnitState($unit);
                if ($unitId !== '' && $uid === $unitId) {
                    return true;
                }
            }
        }
        $this->ensureDefaultCmds();
        return false;
    }

    public static function dependancy_info() {
        $return = [
            'state' => 'nok',
            'log' => log::getPathToLog(__CLASS__ . '_update'),
            'progress_file' => jeedom::getTmpFolder('melcloudhome') . '/dependance'
        ];
        $resDir = realpath(dirname(__FILE__) . '/../../resources/climaird');
        $pythonBin = $resDir ? ($resDir . '/venv/bin/python') : '';
        if ($pythonBin !== '' && file_exists($pythonBin) && is_executable($pythonBin)) {
            $out = [];
            $rc = 0;
            @exec(escapeshellarg($pythonBin) . ' -c "import aiohttp, httpx, aiomelcloudhome" >/dev/null 2>&1', $out, $rc);
            if ($rc === 0) {
                $return['state'] = 'ok';
            }
        }
        return $return;
    }

    public static function dependancy_install() {
        log::remove(__CLASS__ . '_update');
        $resDir = realpath(dirname(__FILE__) . '/../../resources/climaird');
        if (!$resDir || !is_dir($resDir)) {
            log::add('melcloudhome', 'error', 'Répertoire resources/climaird introuvable pour l\'installation des dépendances.');
            return false;
        }
        $venvDir = $resDir . '/venv';
        $reqFile = $resDir . '/requirements.txt';
        $progressFile = jeedom::getTmpFolder('melcloudhome') . '/dependance';
        $cmd = 'set -e; '
            . 'echo 10 > ' . escapeshellarg($progressFile) . '; '
            . 'if [ ! -d ' . escapeshellarg($venvDir) . ' ]; then python3 -m venv ' . escapeshellarg($venvDir) . '; fi; '
            . 'echo 40 > ' . escapeshellarg($progressFile) . '; '
            . escapeshellarg($venvDir . '/bin/pip') . ' install --upgrade pip; '
            . 'echo 70 > ' . escapeshellarg($progressFile) . '; '
            . escapeshellarg($venvDir . '/bin/pip') . ' install -r ' . escapeshellarg($reqFile) . '; '
            . 'chown -R www-data:www-data ' . escapeshellarg($resDir) . '; '
            . 'rm -f ' . escapeshellarg($progressFile);
        return [
            'script' => '/bin/bash -c ' . escapeshellarg($cmd),
            'log' => log::getPathToLog(__CLASS__ . '_update')
        ];
    }

    public static function deamon_info() {
        $return = [
            'state' => 'nok',
            'launchable' => 'ok',
            'launchable_message' => '',
            'log' => 'climaird'
        ];
        $resDir = realpath(dirname(__FILE__) . '/../../resources/climaird');
        $pythonBin = $resDir ? ($resDir . '/venv/bin/python') : '';
        if ($pythonBin === '' || !file_exists($pythonBin)) {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = self::tr(
                'Les dépendances Python ne sont pas encore installées. Cliquez sur « Relancer » dans la section Dépendances.',
                'Python dependencies are not installed yet. Click "Restart" in the Dependencies section.'
            );
            return $return;
        }
        $email = trim((string) config::byKey('melcloud_email', 'melcloudhome', ''));
        $password = (string) config::byKey('melcloud_password', 'melcloudhome', '');
        $tokenFile = self::getTokenFilePath();
        if (($email === '' || $password === '') && !file_exists($tokenFile)) {
            $return['launchable'] = 'nok';
            $return['launchable_message'] = self::tr(
                'Renseignez l\'email et le mot de passe MelcloudHome dans la configuration du plugin.',
                'Please enter your MelcloudHome email and password in the plugin configuration.'
            );
            return $return;
        }
        $pidFile = jeedom::getTmpFolder('melcloudhome') . '/deamon.pid';
        if (file_exists($pidFile)) {
            $pid = (int) trim(file_get_contents($pidFile));
            if ($pid > 0 && posix_kill($pid, 0)) {
                $return['state'] = 'ok';
            }
        }
        return $return;
    }

    public static function deamon_start() {
        self::deamon_stop();
        $resDir = realpath(dirname(__FILE__) . '/../../resources/climaird');
        $pythonBin = $resDir ? ($resDir . '/venv/bin/python') : '';
        if ($pythonBin === '' || !file_exists($pythonBin)) {
            log::add('melcloudhome', 'error', 'Environnement Python introuvable (' . ($resDir ?: 'resources/climaird') . '/venv/bin/python). Lancez l\'installation des dépendances.');
            return false;
        }
        $script = $resDir . '/climaird.py';
        $tokenFile = self::getTokenFilePath();
        $pidFile = jeedom::getTmpFolder('melcloudhome') . '/deamon.pid';
        $port = self::getDaemonPort();
        $pollInterval = (int) config::byKey('poll_interval', 'melcloudhome', 60);
        if ($pollInterval < 10) {
            $pollInterval = 60;
        }
        $email = (string) config::byKey('melcloud_email', 'melcloudhome', '');
        $password = (string) config::byKey('melcloud_password', 'melcloudhome', '');
        $apikey = jeedom::getApiKey('melcloudhome');
        $callbackUrl = network::getNetworkAccess('internal', 'proto:127.0.0.1:port:comp') . '/plugins/melcloudhome/core/php/jeeMelcloudHome.php';
        $logLevel = log::convertLogLevel(log::getLogLevel('climaird'));

        $envPrefix = 'MELCLOUD_EMAIL=' . escapeshellarg($email) . ' MELCLOUD_PASSWORD=' . escapeshellarg($password) . ' ';
        $cmd = escapeshellarg($pythonBin) . ' ' . escapeshellarg($script)
            . ' --host 127.0.0.1'
            . ' --port ' . escapeshellarg((string) $port)
            . ' --token-file ' . escapeshellarg($tokenFile)
            . ' --pid-file ' . escapeshellarg($pidFile)
            . ' --poll-interval ' . escapeshellarg((string) $pollInterval)
            . ' --callback-url ' . escapeshellarg($callbackUrl)
            . ' --apikey ' . escapeshellarg($apikey)
            . ' --loglevel ' . escapeshellarg($logLevel);

        $logPath = log::getPathToLog('climaird');
        log::add('melcloudhome', 'info', 'Démarrage du démon climaird sur 127.0.0.1:' . $port);
        log::add('melcloudhome', 'debug', 'Commande démon (sans mot de passe) : python=' . $pythonBin . ' port=' . $port . ' poll=' . $pollInterval . ' callback=' . $callbackUrl . ' loglevel=' . $logLevel);
        exec($envPrefix . 'nohup ' . $cmd . ' >> ' . escapeshellarg($logPath) . ' 2>&1 &');

        $i = 0;
        while ($i < 20) {
            $info = self::deamon_info();
            if ($info['state'] === 'ok') {
                return true;
            }
            sleep(1);
            $i++;
        }
        log::add('melcloudhome', 'error', 'Impossible de démarrer le démon climaird.');
        return false;
    }

    public static function deamon_stop() {
        $pidFile = jeedom::getTmpFolder('melcloudhome') . '/deamon.pid';
        if (file_exists($pidFile)) {
            $pid = (int) trim(file_get_contents($pidFile));
            if ($pid > 0 && posix_kill($pid, 0)) {
                posix_kill($pid, 15);
                usleep(500000);
                if (posix_kill($pid, 0)) {
                    posix_kill($pid, 9);
                }
            }
            @unlink($pidFile);
        }
        $port = self::getDaemonPort();
        if ($port > 0) {
            @exec('pkill -f "climaird.py.*--port ' . (int) $port . '" >/dev/null 2>&1');
            usleep(300000);
        }
    }

    public static function sendToDaemon($endpoint, array $payload = []) {
        $port = self::getDaemonPort();
        $url = 'http://127.0.0.1:' . $port . $endpoint;
        log::add('melcloudhome', 'debug', 'Envoi requête démon POST ' . $url . ' payload=' . json_encode($payload));
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        log::add('melcloudhome', 'debug', 'Réponse démon HTTP ' . $httpCode . ' errno=' . $errno . ' raw=' . $raw);
        if ($errno !== 0) {
            throw new Exception(self::tr(
                'Erreur communication démon MelcloudHome : ',
                'MelcloudHome daemon communication error: '
            ) . $error);
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
            $msg = is_array($decoded) ? ($decoded['error'] ?? self::tr('Réponse invalide du démon', 'Invalid daemon response')) : self::tr('Réponse invalide du démon', 'Invalid daemon response');
            throw new Exception(self::tr('Commande refusée par le démon: ', 'Command rejected by daemon: ') . $msg);
        }
        return $decoded;
    }

    public static function syncUnitsFromSnapshot(array $units) {
        log::add('melcloudhome', 'debug', '[ÉTAPE syncUnitsFromSnapshot] Réception snapshot avec ' . count($units) . ' unité(s)');
        if (!empty($units)) {
            config::save('last_snapshot_json', json_encode($units), 'melcloudhome');
        }
        $existingByUnitId = [];
        foreach (self::byType('melcloudhome') as $eq) {
            $uid = trim((string) $eq->getConfiguration('unit_id', ''));
            if ($uid !== '') {
                $existingByUnitId[$uid] = $eq;
            }
        }

        $created = 0;
        $total = 0;
        foreach ($units as $unit) {
            if (!is_array($unit)) {
                continue;
            }
            $unitId = trim((string) ($unit['id'] ?? ''));
            if ($unitId === '') {
                continue;
            }
            $total++;
            if (!isset($existingByUnitId[$unitId])) {
                $name = trim((string) ($unit['name'] ?? ''));
                if ($name === '') {
                    $name = self::tr('Clim ', 'AC ') . substr($unitId, 0, 8);
                }
                $eq = new melcloudhome();
                $eq->setEqType_name('melcloudhome');
                $eq->setName($name);
                $eq->setConfiguration('unit_id', $unitId);
                $eq->setIsEnable(1);
                $eq->setIsVisible(1);
                $eq->save();
                $existingByUnitId[$unitId] = $eq;
                $created++;
            }

            $eqTarget = $existingByUnitId[$unitId];
            $eqTarget->applyUnitState($unit);
        }
        return ['created' => $created, 'total' => $total];
    }

    public function syncExtraUnitCmds(array $unit) {
        $extraMap = [];
        if (isset($unit['all_settings']) && is_array($unit['all_settings'])) {
            foreach ($unit['all_settings'] as $k => $v) {
                $extraMap[(string) $k] = $v;
            }
        }
        foreach (['rssi', 'timezone'] as $metaKey) {
            if (array_key_exists($metaKey, $unit) && $unit[$metaKey] !== null && $unit[$metaKey] !== '') {
                $extraMap[$metaKey] = $unit[$metaKey];
            }
        }

        $defaultVisibleNorms = [
            'vanehorizontal',
            'vanevertical',
        ];
        $reservedKeys = [
            'power',
            'roomtemperature',
            'settemperature',
            'operationmode',
            'setfanspeed',
            'isalive',
            'rssi',
            'actualfanspeed',
            'isconnected',
            'vanehorizontaldirection',
            'vaneverticaldirection',
            'vanehorizontal',
            'vanevertical',
            'isinerror',
            'instandbymode',
            'errorcode',
        ];
        foreach ($extraMap as $rawKey => $val) {
            $norm = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $rawKey));
            if (in_array($norm, $reservedKeys, true)) {
                continue;
            }
            $logicalId = self::slugifySettingKey($rawKey);
            $humanName = self::humanizeSettingKey($rawKey);
            $cmd = $this->getCmd(null, $logicalId);
            if (!is_object($cmd)) {
                $byName = $this->findCmdByNameCaseInsensitive($humanName);
                if (is_object($byName)) {
                    $cmd = $byName;
                    $cmd->setLogicalId($logicalId);
                }
            }
            if (!is_object($cmd)) {
                $subType = 'string';
                $unite = '';
                if (is_bool($val) || in_array(strtolower((string) $val), ['true', 'false'], true)) {
                    $subType = 'binary';
                } elseif (is_int($val) || is_float($val) || (is_string($val) && is_numeric($val))) {
                    $subType = 'numeric';
                    if (stripos((string) $rawKey, 'temp') !== false) {
                        $unite = '°C';
                    } elseif (stripos((string) $rawKey, 'rssi') !== false) {
                        $unite = 'dBm';
                    }
                }
                $cmd = new melcloudhomeCmd();
                $cmd->setLogicalId($logicalId);
                $cmd->setEqLogic_id($this->getId());
                $cmd->setName($humanName);
                $cmd->setType('info');
                $cmd->setSubType($subType);
                if ($unite !== '') {
                    $cmd->setUnite($unite);
                }
                $cmd->setIsVisible(in_array($norm, $defaultVisibleNorms, true) ? 1 : 0);
                if ($cmd->getType() === 'info') {
                    $cmd->setIsHistorized(1);
                }
                try {
                    $cmd->save();
                } catch (Exception $e) {
                    log::add('melcloudhome', 'debug', 'Commande déjà existante ignorée (' . $humanName . ') : ' . $e->getMessage());
                }
            }
        }
    }


    public function linkSetTempUpdateCmd($forceSave = false) {
        $sliderCmd = $this->getCmd(null, 'set_temp_cmd');
        $infoCmd = $this->getCmd(null, 'set_temp');
        if (!is_object($sliderCmd) || !is_object($infoCmd)) {
            return;
        }
        $changed = false;
        if ((string) $sliderCmd->getConfiguration('minValue', '') !== '16') {
            $sliderCmd->setConfiguration('minValue', 16);
            $changed = true;
        }
        if ((string) $sliderCmd->getConfiguration('maxValue', '') !== '30') {
            $sliderCmd->setConfiguration('maxValue', 30);
            $changed = true;
        }
        if ((float) $sliderCmd->getConfiguration('step', 0) != 0.5) {
            $sliderCmd->setConfiguration('step', 0.5);
            $changed = true;
        }
        if ((float) $sliderCmd->getDisplay('step', 0) != 0.5) {
            $sliderCmd->setDisplay('step', 0.5);
            $changed = true;
        }
        if (method_exists($sliderCmd, 'setTemplate')) {
            if ((string) $sliderCmd->getTemplate('dashboard', '') !== 'button') {
                $sliderCmd->setTemplate('dashboard', 'button');
                $changed = true;
            }
            if ((string) $sliderCmd->getTemplate('mobile', '') !== 'button') {
                $sliderCmd->setTemplate('mobile', 'button');
                $changed = true;
            }
        }
        $targetCmdName = self::tr('Consigne', 'Setpoint');
        if ((string) $sliderCmd->getName() !== $targetCmdName) {
            $sliderCmd->setName($targetCmdName);
            $changed = true;
        }
        $infoId = (string) $infoCmd->getId();
        if ($infoId !== '') {
            $ref = '#' . $infoId . '#';
            if (method_exists($sliderCmd, 'setValue') && (string) $sliderCmd->getValue() !== $ref) {
                $sliderCmd->setValue($ref);
                $changed = true;
            }
            if ((string) $sliderCmd->getConfiguration('updateCmdId', '') !== $infoId) {
                $sliderCmd->setConfiguration('updateCmdId', $infoId);
                $changed = true;
            }
            if ((string) $sliderCmd->getConfiguration('updateCmdValue', '') !== $ref) {
                $sliderCmd->setConfiguration('updateCmdValue', $ref);
                $changed = true;
            }
        }
        if ($changed || $forceSave) {
            try {
                $sliderCmd->save();
            } catch (Exception $e) {
                log::add('melcloudhome', 'debug', 'Maj liaison set_temp_cmd -> set_temp ignorée : ' . $e->getMessage());
            }
        }
    }

    public function linkSelectUpdateCmd($selectLogicalId, $infoLogicalId, $forceSave = false) {
        $selectCmd = $this->getCmd(null, $selectLogicalId);
        $infoCmd = $this->getCmd(null, $infoLogicalId);
        if (!is_object($selectCmd) || !is_object($infoCmd)) {
            return;
        }
        $changed = false;
        $infoId = (string) $infoCmd->getId();
        if ($infoId !== '') {
            $ref = '#' . $infoId . '#';
            if (method_exists($selectCmd, 'setValue') && (string) $selectCmd->getValue() !== $ref) {
                $selectCmd->setValue($ref);
                $changed = true;
            }
            if ((string) $selectCmd->getConfiguration('updateCmdId', '') !== $infoId) {
                $selectCmd->setConfiguration('updateCmdId', $infoId);
                $changed = true;
            }
            if ((string) $selectCmd->getConfiguration('updateCmdValue', '') !== $ref) {
                $selectCmd->setConfiguration('updateCmdValue', $ref);
                $changed = true;
            }
        }
        if ($changed || $forceSave) {
            try {
                $selectCmd->save();
            } catch (Exception $e) {
                log::add('melcloudhome', 'debug', 'Maj liaison ' . $selectLogicalId . ' -> ' . $infoLogicalId . ' ignorée : ' . $e->getMessage());
            }
        }
    }

    public function linkAllSelectUpdateCmds($forceSave = false) {
        $this->linkSetTempUpdateCmd($forceSave);
        $this->linkSelectUpdateCmd('set_operation_mode_cmd', 'operation_mode', $forceSave);
        $this->linkSelectUpdateCmd('set_fan_speed_cmd', 'set_fan_speed', $forceSave);
        $this->linkSelectUpdateCmd('set_vane_horizontal_cmd', 'vane_horizontal_direction', $forceSave);
        $this->linkSelectUpdateCmd('set_vane_vertical_cmd', 'vane_vertical_direction', $forceSave);
    }

    private function applySetpointDefaultsAndValues($rawSetTemp) {
        $this->linkAllSelectUpdateCmds();
        foreach (['rssi', 'room_temp', 'set_temp'] as $tileLogicalId) {
            $tileCmd = $this->getCmd(null, $tileLogicalId);
            if (is_object($tileCmd) && method_exists($tileCmd, 'setTemplate')) {
                $changedTpl = false;
                if ((string) $tileCmd->getTemplate('dashboard') !== 'tile') {
                    $tileCmd->setTemplate('dashboard', 'tile');
                    $changedTpl = true;
                }
                if ((string) $tileCmd->getTemplate('mobile') !== 'tile') {
                    $tileCmd->setTemplate('mobile', 'tile');
                    $changedTpl = true;
                }
                if ($changedTpl) {
                    try {
                        $tileCmd->save();
                    } catch (Exception $e) {
                        log::add('melcloudhome', 'debug', 'Template tile ignoré (' . $tileLogicalId . ') : ' . $e->getMessage());
                    }
                }
            }
        }
        $cmdMinus = $this->getCmd(null, 'temp_minus');
        if (is_object($cmdMinus) && (string) $cmdMinus->getName() !== 'T -0.5°C') {
            $cmdMinus->setName('T -0.5°C');
            try { $cmdMinus->save(); } catch (Exception $e) {}
        }
        $cmdPlus = $this->getCmd(null, 'temp_plus');
        if (is_object($cmdPlus) && (string) $cmdPlus->getName() !== 'T +0.5°C') {
            $cmdPlus->setName('T +0.5°C');
            try { $cmdPlus->save(); } catch (Exception $e) {}
        }
        $setTempInfoCmd = $this->getCmd(null, 'set_temp');
        if (is_object($setTempInfoCmd) && (int) $setTempInfoCmd->getIsVisible() !== 1) {
            $setTempInfoCmd->setIsVisible(1);
            try {
                $setTempInfoCmd->save();
            } catch (Exception $e) {
                log::add('melcloudhome', 'debug', 'Visibilité Consigne Info ignorée : ' . $e->getMessage());
            }
        }
        if ($rawSetTemp === null || $rawSetTemp === '' || !is_numeric((string) $rawSetTemp)) {
            return;
        }
        $parsedTemp = (float) $rawSetTemp;
        if ($parsedTemp <= 0.0 || $parsedTemp < 16.0 || $parsedTemp > 30.0) {
            return;
        }
        $setTempVal = round(round($parsedTemp * 2.0) / 2.0, 1);
        $this->checkAndUpdateCmd('set_temp', $setTempVal);
        $sliderCmd = $this->getCmd(null, 'set_temp_cmd');
        if (is_object($sliderCmd)) {
            $sliderCmd->event($setTempVal);
        }
    }

    public function applyUnitState(array $unit) {
        log::add('melcloudhome', 'debug', '[ÉTAPE applyUnitState] Application état unité eqLogic_id=' . $this->getId() . ' payload=' . json_encode($unit));
        if (!is_object($this->getCmd(null, 'set_temp_cmd')) || !is_object($this->getCmd(null, 'set_operation_mode_cmd'))) {
            $this->ensureDefaultCmds();
        }
        $this->syncExtraUnitCmds($unit);

        if (array_key_exists('is_alive', $unit) && $unit['is_alive'] !== null) {
            $this->checkAndUpdateCmd('is_alive', $unit['is_alive'] ? 1 : 0);
        } elseif (array_key_exists('is_connected', $unit) && $unit['is_connected'] !== null) {
            $this->checkAndUpdateCmd('is_alive', $unit['is_connected'] ? 1 : 0);
        }
        if (array_key_exists('rssi', $unit) && $unit['rssi'] !== null && $unit['rssi'] !== '' && is_numeric((string) $unit['rssi'])) {
            $this->checkAndUpdateCmd('rssi', (float) $unit['rssi']);
        }
        if (array_key_exists('power', $unit) && $unit['power'] !== null) {
            $this->checkAndUpdateCmd('power_state', $unit['power'] ? 1 : 0);
        }
        if (array_key_exists('room_temp', $unit) && $unit['room_temp'] !== null && $unit['room_temp'] !== '') {
            $this->checkAndUpdateCmd('room_temp', (float) $unit['room_temp']);
        }

        $rawSetTemp = $unit['set_temp'] ?? null;
        if ($rawSetTemp === null || $rawSetTemp === '' || !is_numeric((string) $rawSetTemp) || (float) $rawSetTemp <= 0.0 || (float) $rawSetTemp < 16.0 || (float) $rawSetTemp > 30.0) {
            $rawSetTemp = null;
        }
        $this->applySetpointDefaultsAndValues($rawSetTemp);

        $rawMode = trim((string) ($unit['operation_mode'] ?? ''));
        if ($rawMode !== '') {
            $modeNorm = self::normalizeOperationModeKey($rawMode);
            $this->checkAndUpdateCmd('operation_mode', $modeNorm);
            $this->syncSelectCmdValue('set_operation_mode_cmd', $modeNorm);
        }

        $fanRaw = trim((string) ($unit['set_fan_speed'] ?? ''));
        if ($fanRaw === '') {
            $fanRaw = trim((string) ($unit['actual_fan_speed'] ?? ''));
        }
        if ($fanRaw !== '') {
            $fanNorm = self::normalizeFanSpeedKey($fanRaw);
            $this->checkAndUpdateCmd('set_fan_speed', $fanNorm);
            $this->syncSelectCmdValue('set_fan_speed_cmd', $fanNorm);
        }

        if (array_key_exists('actual_fan_speed', $unit) && $unit['actual_fan_speed'] !== null && $unit['actual_fan_speed'] !== '') {
            $this->checkAndUpdateCmd('actual_fan_speed', (string) $unit['actual_fan_speed']);
        }

        $vhNorm = self::normalizeVaneHorizontalKey((string) ($unit['vane_horizontal_direction'] ?? 'Auto'));
        $this->checkAndUpdateCmd('vane_horizontal_direction', $vhNorm);
        $this->syncSelectCmdValue('set_vane_horizontal_cmd', $vhNorm);

        $vvNorm = self::normalizeVaneVerticalKey((string) ($unit['vane_vertical_direction'] ?? 'Auto'));
        $this->checkAndUpdateCmd('vane_vertical_direction', $vvNorm);
        $this->syncSelectCmdValue('set_vane_vertical_cmd', $vvNorm);

        if (isset($unit['all_settings']) && is_array($unit['all_settings'])) {
            foreach ($unit['all_settings'] as $rawKey => $val) {
                $logicalId = self::slugifySettingKey($rawKey);
                $cmd = $this->getCmd(null, $logicalId);
                if (is_object($cmd) && $val !== null) {
                    if ($cmd->getSubType() === 'binary') {
                        $bVal = is_bool($val) ? ($val ? 1 : 0) : (in_array(strtolower((string) $val), ['true', '1', 'yes', 'on'], true) ? 1 : 0);
                        $this->checkAndUpdateCmd($logicalId, $bVal);
                    } elseif ($cmd->getSubType() === 'numeric' && is_numeric((string) $val)) {
                        $this->checkAndUpdateCmd($logicalId, (float) $val);
                    } else {
                        $this->checkAndUpdateCmd($logicalId, (string) $val);
                    }
                }
            }
        }

        foreach (['rssi', 'timezone'] as $metaKey) {
            if (array_key_exists($metaKey, $unit) && $unit[$metaKey] !== null) {
                $logicalId = self::slugifySettingKey($metaKey);
                $cmd = $this->getCmd(null, $logicalId);
                if (is_object($cmd)) {
                    if ($cmd->getSubType() === 'binary') {
                        $this->checkAndUpdateCmd($logicalId, $unit[$metaKey] ? 1 : 0);
                    } elseif ($cmd->getSubType() === 'numeric' && is_numeric((string) $unit[$metaKey])) {
                        $this->checkAndUpdateCmd($logicalId, (float) $unit[$metaKey]);
                    } else {
                        $this->checkAndUpdateCmd($logicalId, (string) $unit[$metaKey]);
                    }
                }
            }
        }
    }

    public function postSave() {
        log::add('melcloudhome', 'debug', '[ÉTAPE postSave] Début postSave eqLogic_id=' . $this->getId() . ' nom=' . $this->getName() . ' unit_id=' . $this->getConfiguration('unit_id', ''));
        $this->ensureDefaultCmds();
        $unitId = trim((string) $this->getConfiguration('unit_id', ''));
        if ($unitId === '') {
            $this->applySetpointDefaultsAndValues(null);
            return;
        }
        $cached = json_decode((string) config::byKey('last_snapshot_json', 'melcloudhome', '[]'), true);
        if (is_array($cached)) {
            foreach ($cached as $unit) {
                if (is_array($unit) && trim((string) ($unit['id'] ?? '')) === $unitId) {
                    $this->applyUnitState($unit);
                    return;
                }
            }
        }
        $this->applySetpointDefaultsAndValues(null);
        $this->syncSelectCmdValue('set_operation_mode_cmd', 'Automatic');
        $this->syncSelectCmdValue('set_fan_speed_cmd', 'Auto');
        $this->syncSelectCmdValue('set_vane_horizontal_cmd', 'Auto');
        $this->syncSelectCmdValue('set_vane_vertical_cmd', 'Auto');
    }

    public function ensureDefaultCmds() {
        log::add('melcloudhome', 'debug', '[ÉTAPE ensureDefaultCmds] Vérification/création des commandes pour eqLogic_id=' . $this->getId());
        foreach (['toggle', 'is_connected', 'ext_is_connected'] as $remId) {
            $oldCmd = $this->getCmd(null, $remId);
            if (is_object($oldCmd)) {
                $oldCmd->remove();
            }
        }
        $oldIsConnName = $this->findCmdByNameCaseInsensitive('Is Connected');
        if (is_object($oldIsConnName)) {
            $oldIsConnName->remove();
        }
        foreach (['Pale Horizontal Direction', 'Pale Vertical Direction', 'Volet Horizontal Direction', 'Volet Vertical Direction'] as $oldVaneName) {
            $oldVaneCmd = $this->findCmdByNameCaseInsensitive($oldVaneName);
            if (is_object($oldVaneCmd)) {
                $oldVaneCmd->remove();
            }
        }

        $vaneHorizontalList = self::tr(
            'Auto|Auto;Swing|Balayage;Left|Gauche;LeftCentre|Centre gauche;Centre|Centre;RightCentre|Centre droit;Right|Droite',
            'Auto|Auto;Swing|Swing;Left|Left;LeftCentre|LeftCentre;Centre|Centre;RightCentre|RightCentre;Right|Right'
        );
        $vaneVerticalList = self::tr(
            'Auto|Auto;Swing|Balayage;One|Position 1;Two|Position 2;Three|Position 3;Four|Position 4;Five|Position 5',
            'Auto|Auto;Swing|Swing;One|One;Two|Two;Three|Three;Four|Four;Five|Five'
        );

        $cmds = [
            [
                'logicalId' => 'is_alive',
                'name' => self::tr('Connecté', 'Connected'),
                'type' => 'info',
                'subType' => 'binary',
                'isVisible' => 1,
                'order' => 1
            ],
            [
                'logicalId' => 'rssi',
                'name' => 'RSSI',
                'type' => 'info',
                'subType' => 'numeric',
                'unite' => 'dBm',
                'template' => [
                    'dashboard' => 'tile',
                    'mobile' => 'tile'
                ],
                'isVisible' => 1,
                'order' => 2
            ],
            [
                'logicalId' => 'power_state',
                'name' => self::tr('Etat', 'State'),
                'type' => 'info',
                'subType' => 'binary',
                'isVisible' => 1,
                'order' => 3
            ],
            [
                'logicalId' => 'room_temp',
                'name' => 'Temperature',
                'type' => 'info',
                'subType' => 'numeric',
                'unite' => '°C',
                'template' => [
                    'dashboard' => 'tile',
                    'mobile' => 'tile'
                ],
                'isVisible' => 1,
                'order' => 4
            ],
            [
                'logicalId' => 'set_temp',
                'name' => self::tr('Consigne Info', 'Target Temperature Info'),
                'type' => 'info',
                'subType' => 'numeric',
                'unite' => '°C',
                'template' => [
                    'dashboard' => 'tile',
                    'mobile' => 'tile'
                ],
                'isVisible' => 1,
                'order' => 5
            ],
            [
                'logicalId' => 'actual_fan_speed',
                'name' => self::tr('Vitesse actuelle', 'Actual Fan Speed'),
                'type' => 'info',
                'subType' => 'string',
                'isVisible' => 1,
                'order' => 6
            ],
            [
                'logicalId' => 'vane_horizontal_direction',
                'name' => self::tr('Volet horizontal', 'Horizontal Vane'),
                'type' => 'info',
                'subType' => 'string',
                'isVisible' => 1,
                'order' => 7
            ],
            [
                'logicalId' => 'vane_vertical_direction',
                'name' => self::tr('Volet vertical', 'Vertical Vane'),
                'type' => 'info',
                'subType' => 'string',
                'isVisible' => 1,
                'order' => 8
            ],
            [
                'logicalId' => 'operation_mode',
                'name' => self::tr('Mode courant', 'Operation mode'),
                'type' => 'info',
                'subType' => 'string',
                'isVisible' => 1,
                'order' => 9
            ],
            [
                'logicalId' => 'set_fan_speed',
                'name' => self::tr('Ventilation courante', 'Fan speed'),
                'type' => 'info',
                'subType' => 'string',
                'isVisible' => 1,
                'order' => 10
            ],
            [
                'logicalId' => 'set_temp_cmd',
                'name' => self::tr('Consigne', 'Setpoint'),
                'type' => 'action',
                'subType' => 'slider',
                'unite' => '°C',
                'generic_type' => 'THERMOSTAT_SETPOINT',
                'configuration' => [
                    'minValue' => 16,
                    'maxValue' => 30,
                    'step' => 0.5
                ],
                'display' => [
                    'step' => 0.5
                ],
                'template' => [
                    'dashboard' => 'button',
                    'mobile' => 'button'
                ],
                'isVisible' => 1,
                'order' => 11
            ],
            [
                'logicalId' => 'on',
                'name' => self::tr('Allumer', 'On'),
                'type' => 'action',
                'subType' => 'other',
                'isVisible' => 1,
                'order' => 12,
                'display' => ['forceReturnLineBefore' => 1, 'forceReturnLineAfter' => 0]
            ],
            [
                'logicalId' => 'off',
                'name' => self::tr('Eteindre', 'Off'),
                'type' => 'action',
                'subType' => 'other',
                'isVisible' => 1,
                'order' => 13,
                'display' => ['forceReturnLineBefore' => 0, 'forceReturnLineAfter' => 1]
            ],
            [
                'logicalId' => 'temp_minus',
                'name' => 'T -0.5°C',
                'type' => 'action',
                'subType' => 'other',
                'isVisible' => 1,
                'order' => 14
            ],
            [
                'logicalId' => 'temp_plus',
                'name' => 'T +0.5°C',
                'type' => 'action',
                'subType' => 'other',
                'isVisible' => 1,
                'order' => 15
            ],
            [
                'logicalId' => 'set_operation_mode_cmd',
                'name' => self::tr('Définir mode', 'Set mode'),
                'type' => 'action',
                'subType' => 'select',
                'configuration' => [
                    'listValue' => self::tr(
                        'Automatic|Auto;Cool|Froid;Heat|Chaud;Dry|Déshumidification;Fan|Ventilation',
                        'Automatic|Auto;Cool|Cool;Heat|Heat;Dry|Dry;Fan|Fan'
                    )
                ],
                'isVisible' => 1,
                'order' => 16
            ],
            [
                'logicalId' => 'set_fan_speed_cmd',
                'name' => self::tr('Définir ventilation', 'Set fan speed'),
                'type' => 'action',
                'subType' => 'select',
                'configuration' => [
                    'listValue' => self::tr(
                        'Auto|Auto;Off|Silencieux;One|Vitesse 1;Two|Vitesse 2;Three|Vitesse 3;Four|Vitesse 4;Five|Vitesse 5',
                        'Auto|Auto;Off|Silent;One|Speed 1;Two|Speed 2;Three|Speed 3;Four|Speed 4;Five|Speed 5'
                    )
                ],
                'isVisible' => 1,
                'order' => 17
            ],
            [
                'logicalId' => 'set_vane_horizontal_cmd',
                'name' => self::tr('Définir volet horizontal', 'Set horizontal vane'),
                'type' => 'action',
                'subType' => 'select',
                'configuration' => [
                    'listValue' => $vaneHorizontalList
                ],
                'isVisible' => 1,
                'order' => 18
            ],
            [
                'logicalId' => 'set_vane_vertical_cmd',
                'name' => self::tr('Définir volet vertical', 'Set vertical vane'),
                'type' => 'action',
                'subType' => 'select',
                'configuration' => [
                    'listValue' => $vaneVerticalList
                ],
                'isVisible' => 1,
                'order' => 19
            ],
            [
                'logicalId' => 'refresh',
                'name' => self::tr('Rafraichir', 'Refresh'),
                'type' => 'action',
                'subType' => 'other',
                'isVisible' => 1,
                'order' => 20
            ]
        ];

        foreach (['is_in_error', 'in_standby_mode', 'error_code'] as $obsoleteId) {
            $oldCmd = $this->getCmd(null, $obsoleteId);
            if (is_object($oldCmd)) {
                try {
                    $oldCmd->remove();
                } catch (Exception $e) {
                    log::add('melcloudhome', 'debug', 'Suppression commande obsolète ignorée (' . $obsoleteId . ') : ' . $e->getMessage());
                }
            }
        }

        foreach ($cmds as $spec) {
            $cmd = $this->findOrCreateCmd($spec['logicalId'], $spec['name'], $spec['type'], $spec['subType']);
            $cmd->setName($spec['name']);
            if (isset($spec['unite'])) {
                $cmd->setUnite($spec['unite']);
            }
            if (isset($spec['generic_type']) && method_exists($cmd, 'setGeneric_type')) {
                $cmd->setGeneric_type($spec['generic_type']);
            }
            if (isset($spec['isVisible'])) {
                $cmd->setIsVisible($spec['isVisible']);
                $cmd->setIsHistorized(1);
            }
            if (isset($spec['order'])) {
                $cmd->setOrder($spec['order']);
            }
            if (isset($spec['configuration'])) {
                foreach ($spec['configuration'] as $k => $v) {
                    $cmd->setConfiguration($k, $v);
                }
                if (isset($spec['configuration']['listValue'])) {
                    $cmd->setConfiguration('listValue', $spec['configuration']['listValue']);
                }
            }
            if (isset($spec['template']) && method_exists($cmd, 'setTemplate')) {
                foreach ($spec['template'] as $k => $v) {
                    $cmd->setTemplate($k, $v);
                }
            }
            if (isset($spec['display'])) {
                foreach ($spec['display'] as $k => $v) {
                    $cmd->setDisplay($k, $v);
                }
            }
            try {
                $cmd->save();
            } catch (Exception $e) {
                log::add('melcloudhome', 'debug', 'Sauvegarde commande (' . $spec['logicalId'] . ') ignorée : ' . $e->getMessage());
            }
        }

        $this->linkAllSelectUpdateCmds();
        $setTempInfo = $this->getCmd(null, 'set_temp');
        $setTempSlider = $this->getCmd(null, 'set_temp_cmd');
        $curConsigne = is_object($setTempInfo) ? $setTempInfo->execCmd() : '';
        $validTemp = ($curConsigne !== '' && is_numeric($curConsigne) && (float) $curConsigne >= 10.0 && (float) $curConsigne <= 35.0)
            ? round(max(16.0, min(30.0, round(((float) $curConsigne) * 2.0) / 2.0)), 1)
            : 21;

        if (is_object($setTempInfo)) {
            $this->checkAndUpdateCmd('set_temp', $validTemp);
        }
        if (is_object($setTempSlider)) {
            $setTempSlider->event($validTemp);
        }

        $this->syncSelectCmdValue('set_operation_mode_cmd', 'Automatic');
        $this->syncSelectCmdValue('set_fan_speed_cmd', 'Auto');
        $this->syncSelectCmdValue('set_vane_horizontal_cmd', 'Auto');
        $this->syncSelectCmdValue('set_vane_vertical_cmd', 'Auto');
    }
}

class melcloudhomeCmd extends cmd {
    public function execute($_options = []) {
        $eqLogic = $this->getEqLogic();
        $logicalId = $this->getLogicalId();
        if ($logicalId === 'refresh') {
            $eqLogic->refreshFromDaemon();
            return;
        }

        $unitId = trim((string) $eqLogic->getConfiguration('unit_id', ''));
        if ($unitId === '') {
            throw new Exception(melcloudhome::tr(
                'Veuillez renseigner unit_id dans la configuration de l\'équipement.',
                'Please set unit_id in the equipment configuration.'
            ));
        }

        log::add('melcloudhome', 'debug', 'Exécution commande logicalId=' . $logicalId . ' unit_id=' . $unitId . ' options=' . json_encode($_options));
        log::add('melcloudhome', 'debug', '[ÉTAPE 1/4] Commande reçue : id=' . $this->getId() . ' nom=' . $this->getName() . ' logicalId=' . $logicalId . ' unit_id=' . $unitId . ' options=' . json_encode($_options));

        if ($logicalId === 'on') {
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Préparation envoi démon (/command) : power=true sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'power' => true]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour power=true (aucune mise à jour forcée de commande à ce stade)');
            return;
        }
        if ($logicalId === 'off') {
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Préparation envoi démon (/command) : power=false sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'power' => false]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour power=false (aucune mise à jour forcée de commande à ce stade)');
            return;
        }
        if ($logicalId === 'set_temp_cmd') {
            $rawSlider = $_options['slider'] ?? ($_options['value'] ?? null);
            if ($rawSlider === null || $rawSlider === '' || !is_numeric($rawSlider) || (float) $rawSlider < 16.0 || (float) $rawSlider > 30.0) {
                $setTempCmd = $eqLogic->getCmd(null, 'set_temp');
                $curVal = is_object($setTempCmd) ? $setTempCmd->execCmd() : '';
                $rawSlider = ($curVal !== '' && is_numeric($curVal) && (float) $curVal >= 16.0 && (float) $curVal <= 30.0) ? (float) $curVal : 21.0;
            }
            $newTemp = round(max(16.0, min(30.0, round(((float) $rawSlider) * 2.0) / 2.0)), 1);
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Consigne slider calculée : raw=' . json_encode($rawSlider) . ' -> target=' . $newTemp . '°C sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'set_temperature' => $newTemp]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour set_temperature=' . $newTemp . ' (aucune actualisation forcée de la commande)');
            $setTempInfo = $eqLogic->getCmd(null, 'set_temp');
            if (is_object($setTempInfo)) {
            }
            return;
        }
        if ($logicalId === 'temp_minus' || $logicalId === 'temp_plus') {
            $delta = ($logicalId === 'temp_plus') ? 0.5 : -0.5;
            $setTempCmd = $eqLogic->getCmd(null, 'set_temp');
            $curVal = is_object($setTempCmd) ? $setTempCmd->execCmd() : '';
            $baseTemp = ($curVal !== '' && is_numeric($curVal) && (float) $curVal >= 16.0 && (float) $curVal <= 30.0)
                ? round(((float) $curVal) * 2.0) / 2.0
                : 21.0;
            $pendingKey = 'pending_set_temp_' . (int) $eqLogic->getId();
            $pendingUntilKey = 'pending_set_temp_until_' . (int) $eqLogic->getId();
            $pendingUntil = (int) config::byKey($pendingUntilKey, 'melcloudhome', 0);
            $pendingVal = config::byKey($pendingKey, 'melcloudhome', '');
            if ($pendingUntil >= time() && $pendingVal !== '' && is_numeric($pendingVal) && (float) $pendingVal >= 16.0 && (float) $pendingVal <= 30.0) {
                $currentTemp = round(((float) $pendingVal) * 2.0) / 2.0;
            } else {
                $currentTemp = $baseTemp;
            }
            $newTemp = round(max(16.0, min(30.0, $currentTemp + $delta)), 1);
            config::save($pendingKey, (string) $newTemp, 'melcloudhome');
            config::save($pendingUntilKey, (string) (time() + 90), 'melcloudhome');
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Ajustement consigne : current=' . $currentTemp . ' delta=' . $delta . ' -> target=' . $newTemp . '°C sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'set_temperature' => $newTemp]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour set_temperature=' . $newTemp . ' (aucune actualisation forcée de la commande)');
            $setTempInfo = $eqLogic->getCmd(null, 'set_temp');
            if (is_object($setTempInfo)) {
            }
            $sliderCmd = $eqLogic->getCmd(null, 'set_temp_cmd');
            if (is_object($sliderCmd)) {
            }
            return;
        }
        if ($logicalId === 'set_operation_mode_cmd') {
            $modeRaw = isset($_options['select']) ? trim((string) $_options['select']) : '';
            if ($modeRaw === '') {
                $curCmd = $eqLogic->getCmd(null, 'operation_mode');
                $modeRaw = is_object($curCmd) ? trim((string) $curCmd->execCmd()) : '';
            }
            $mode = melcloudhome::normalizeOperationModeKey($modeRaw !== '' ? $modeRaw : 'Automatic');
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Mode normalisé : raw="' . $modeRaw . '" -> key="' . $mode . '" sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'operation_mode' => $mode]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour operation_mode=' . $mode . ' (aucune actualisation forcée)');
            return;
        }
        if ($logicalId === 'set_fan_speed_cmd') {
            $fanRaw = isset($_options['select']) ? trim((string) $_options['select']) : '';
            if ($fanRaw === '') {
                $curCmd = $eqLogic->getCmd(null, 'set_fan_speed');
                $fanRaw = is_object($curCmd) ? trim((string) $curCmd->execCmd()) : '';
            }
            $fan = melcloudhome::normalizeFanSpeedKey($fanRaw !== '' ? $fanRaw : 'Auto');
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Ventilation normalisée : raw="' . $fanRaw . '" -> key="' . $fan . '" sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'set_fan_speed' => $fan]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour set_fan_speed=' . $fan . ' (aucune actualisation forcée)');
            return;
        }
        if ($logicalId === 'set_vane_horizontal_cmd') {
            $vhRaw = isset($_options['select']) ? trim((string) $_options['select']) : '';
            if ($vhRaw === '') {
                $curCmd = $eqLogic->getCmd(null, 'vane_horizontal_direction');
                $vhRaw = is_object($curCmd) ? trim((string) $curCmd->execCmd()) : '';
            }
            $vh = melcloudhome::normalizeVaneHorizontalKey($vhRaw !== '' ? $vhRaw : 'Auto');
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Volet horizontal normalisé : raw="' . $vhRaw . '" -> key="' . $vh . '" sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'vane_horizontal_direction' => $vh]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour vane_horizontal_direction=' . $vh . ' (aucune actualisation forcée)');
            return;
        }
        if ($logicalId === 'set_vane_vertical_cmd') {
            $vvRaw = isset($_options['select']) ? trim((string) $_options['select']) : '';
            if ($vvRaw === '') {
                $curCmd = $eqLogic->getCmd(null, 'vane_vertical_direction');
                $vvRaw = is_object($curCmd) ? trim((string) $curCmd->execCmd()) : '';
            }
            $vv = melcloudhome::normalizeVaneVerticalKey($vvRaw !== '' ? $vvRaw : 'Auto');
            log::add('melcloudhome', 'debug', '[ÉTAPE 2/4] Volet vertical normalisé : raw="' . $vvRaw . '" -> key="' . $vv . '" sur unit_id=' . $unitId);
            melcloudhome::sendToDaemon('/command', ['unit_id' => $unitId, 'vane_vertical_direction' => $vv]);
            log::add('melcloudhome', 'debug', '[ÉTAPE 3/4] Réponse démon reçue pour vane_vertical_direction=' . $vv . ' (aucune actualisation forcée)');
            return;
        }
    }
}
