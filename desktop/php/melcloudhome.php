<?php
if (!isConnect('admin')) {
    throw new Exception('{{401 Accès non autorisé}}');
}
$plugin = plugin::byId('melcloudhome');
$pluginInfo = is_object($plugin) ? $plugin->getInfo() : [];
$rawInfoJson = json_decode(@file_get_contents(dirname(__FILE__) . '/../../plugin_info/info.json'), true);
$pluginVersion = is_array($rawInfoJson) && !empty($rawInfoJson['version']) ? (string) $rawInfoJson['version'] : '1.0';
$cloudConnected = (string) config::byKey('cloud_connected', 'melcloudhome', '0') === '1';
$cloudLastSync = (string) config::byKey('cloud_last_sync', 'melcloudhome', '-');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>
<div class="row row-overflow">
  <div class="col-xs-12 eqLogicThumbnailDisplay">
    <legend>
      <i class="fas fa-cog"></i> {{Gestion}}
      <span class="label label-info" style="margin-left:8px;font-size:12px;">v<?php echo htmlspecialchars($pluginVersion, ENT_QUOTES, 'UTF-8'); ?></span>
      <span class="label label-default" style="margin-left:4px;font-size:12px;">{{Bien-être}}</span>
      <?php if ($cloudConnected): ?>
        <span class="label label-success" style="margin-left:6px;font-size:12px;"><i class="fas fa-cloud"></i> {{Cloud connecté}} (<?php echo htmlspecialchars($cloudLastSync, ENT_QUOTES, 'UTF-8'); ?>)</span>
      <?php else: ?>
        <span class="label label-warning" style="margin-left:6px;font-size:12px;"><i class="fas fa-cloud"></i> {{Cloud non synchronisé}}</span>
      <?php endif; ?>
    </legend>
    <div class="eqLogicThumbnailContainer">
      <div class="cursor eqLogicAction logoPrimary" data-action="add">
        <i class="fas fa-plus-circle"></i>
        <br>
        <span>{{Ajouter}}</span>
      </div>
      <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
        <i class="fas fa-wrench"></i>
        <br>
        <span>{{Configuration}}</span>
      </div>
      <div class="cursor logoSuccess" id="bt_syncMelcloudHome">
        <i class="fas fa-sync-alt"></i>
        <br>
        <span>{{Synchroniser}}</span>
      </div>
    </div>

    <legend><i class="fas fa-snowflake"></i> {{Mes climatisations MelcloudHome}}</legend>
    <div class="eqLogicThumbnailContainer">
      <?php
      foreach ($eqLogics as $eqLogic) {
          $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
          echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
          echo '<img src="' . $plugin->getPathImgIcon() . '" />';
          echo '<br>';
          echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
          echo '</div>';
      }
      ?>
    </div>
  </div>

  <div class="col-xs-12 eqLogic" style="display: none;">
    <div class="input-group pull-right" style="display:inline-flex">
      <span class="input-group-btn">
        <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i> {{Configuration avancée}}</a>
        <a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
        <a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
      </span>
    </div>

    <ul class="nav nav-tabs" role="tablist">
      <li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fa fa-arrow-circle-left"></i></a></li>
      <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
      <li role="presentation"><a href="#commandtab" aria-controls="profile" role="tab" data-toggle="tab"><i class="fa fa-list-alt"></i> {{Commandes}}</a></li>
    </ul>

    <div class="tab-content" style="height:calc(100% - 50px); overflow:auto; overflow-x:hidden;">
      <div role="tabpanel" class="tab-pane active" id="eqlogictab">
        <br/>
        <form class="form-horizontal">
          <fieldset>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Nom de l'équipement}}</label>
              <div class="col-sm-4">
                <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display: none;" />
                <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de la clim}}" />
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Objet parent}}</label>
              <div class="col-sm-4">
                <select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
                  <option value="">{{Aucun}}</option>
                  <?php
                  foreach (jeeObject::all() as $object) {
                      echo '<option value="' . $object->getId() . '">' . $object->getName() . '</option>';
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{Options}}</label>
              <div class="col-sm-6">
                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked/>{{Activer}}</label>
                <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked/>{{Visible}}</label>
              </div>
            </div>
            <div class="form-group">
              <label class="col-sm-3 control-label">{{ID de l'unité MelcloudHome (unit_id)}}</label>
              <div class="col-sm-4">
                <input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="unit_id" placeholder="UUID de l'unité" />
              </div>
            </div>
          </fieldset>
        </form>
      </div>

      <div role="tabpanel" class="tab-pane" id="commandtab">
        <br/>
        <table id="table_cmd" class="table table-bordered table-condensed">
          <thead>
            <tr>
              <th>{{ID}}</th>
              <th>{{Nom}}</th>
              <th>{{Type}}</th>
              <th>{{Paramètres}}</th>
              <th>{{Action}}</th>
            </tr>
          </thead>
          <tbody>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include_file('desktop', 'melcloudhome', 'js', 'melcloudhome'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
