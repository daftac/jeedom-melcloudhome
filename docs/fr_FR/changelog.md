# Changelog — MelcloudHome

> **Important :** en cas de mise à jour non listée ici, consultez directement l'historique des commits du dépôt GitHub.

## Version 1.0 (2026-12-01)

- **Lancement initial du plugin MelcloudHome** (auteur : **Daftac**, éditeur : **DAFTEC**) pour la connexion aux équipements **Mitsubishi Electric** via **MELCloud Home** (validé avec la carte adaptateur **MAC-597**).
- **Démon Python local (`climaird.py`) :** authentification MELCloud Home, gestion persistante des jetons (`token_state.json`), polling configurable et rappel temps réel vers Jeedom (`jeeMelcloudHome.php`).
- **Installation automatisée des dépendances Python :** gestion dédiée de l'environnement virtuel `resources/climaird/venv` (`dependancy_info` / `dependancy_install`).
- **Commandes et ergonomie Dashboard :**
  - Affichage par défaut de **Consigne Info** (`set_temp`) et application du widget `tile` sur **RSSI**, **Temperature** et **Consigne Info**.
  - Boutons de réglage fin **T -0.5°C** et **T +0.5°C** avec cumul intelligent sur 90 secondes lors d'appuis successifs.
  - Contrôle complet de l'alimentation, de la consigne (`16`–`30 °C`), du mode, de la ventilation et des volets horizontal/vertical.
- **Interface multilingue (`fr_FR` / `en_US`)** et icône officielle MELCloud Home au format Jeedom.
