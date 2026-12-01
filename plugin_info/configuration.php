<?php
require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
    throw new Exception('{{401 - Accès non autorisé}}');
}
$pluginObj = plugin::byId('melcloudhome');
$pluginInfo = is_object($pluginObj) ? $pluginObj->getInfo() : [];
$rawInfoJson = json_decode(@file_get_contents(dirname(__FILE__) . '/info.json'), true);
$pluginVersion = is_array($rawInfoJson) && !empty($rawInfoJson['version']) ? (string) $rawInfoJson['version'] : '1.0';
$jeedomLang = config::byKey('language', 'core', 'fr_FR');
$cloudStatus = (string) config::byKey('cloud_connected', 'melcloudhome', '0');
$cloudLastSync = (string) config::byKey('cloud_last_sync', 'melcloudhome', '-');
$cloudError = (string) config::byKey('cloud_last_error', 'melcloudhome', '');
?>
<form class="form-horizontal">
  <fieldset>
    <legend><i class="fas fa-info-circle"></i> {{Informations du plugin}}</legend>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Version du plugin}}</label>
      <div class="col-sm-4">
        <span class="label label-info" style="font-size:13px;padding:6px 10px;display:inline-block;">v<?php echo htmlspecialchars($pluginVersion, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Catégorie}}</label>
      <div class="col-sm-4">
        <span class="form-control-static">{{Bien-être}}</span>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Langue détectée}}</label>
      <div class="col-sm-4">
        <span class="form-control-static"><?php echo htmlspecialchars($jeedomLang, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </div>

    <legend><i class="fas fa-key"></i> {{Authentification MelcloudHome}}</legend>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Email MelcloudHome}}</label>
      <div class="col-sm-4">
        <input class="configKey form-control" data-l1key="melcloud_email" placeholder="email@exemple.com" />
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Mot de passe MelcloudHome}}</label>
      <div class="col-sm-4">
        <input type="password" class="configKey form-control" data-l1key="melcloud_password" autocomplete="new-password" />
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{État connexion cloud}}</label>
      <div class="col-sm-6">
        <?php if ($cloudStatus === '1'): ?>
          <span class="label label-success" style="font-size:12px;padding:5px 10px;"><i class="fas fa-check-circle"></i> {{Connecté au cloud MelcloudHome}}</span>
        <?php elseif ($cloudError !== ''): ?>
          <span class="label label-danger" style="font-size:12px;padding:5px 10px;"><i class="fas fa-exclamation-triangle"></i> {{Erreur de connexion}}</span>
        <?php else: ?>
          <span class="label label-warning" style="font-size:12px;padding:5px 10px;"><i class="fas fa-clock"></i> {{En attente de synchronisation}}</span>
        <?php endif; ?>
        <span class="help-block" style="margin-bottom:0;">{{Dernière synchro :}} <?php echo htmlspecialchars($cloudLastSync, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php if ($cloudError !== ''): ?>
          <span class="help-block text-danger" style="margin-bottom:0;"><?php echo htmlspecialchars($cloudError, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
      </div>
    </div>

    <legend><i class="fas fa-cogs"></i> {{Paramètres du démon}}</legend>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Port HTTP local du démon}}</label>
      <div class="col-sm-2">
        <input type="number" class="configKey form-control" data-l1key="daemon_port" placeholder="55089" />
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-4 control-label">{{Intervalle de polling (secondes)}}</label>
      <div class="col-sm-2">
        <input type="number" class="configKey form-control" data-l1key="poll_interval" placeholder="60" />
      </div>
    </div>
  </fieldset>
</form>
