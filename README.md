# MelcloudHome — Plugin Jeedom

**MelcloudHome** est la nouvelle version de connexion aux équipements de la marque **Mitsubishi Electric** pour **Jeedom** (v4.4+).  
Pour le moment, le plugin a été validé avec la carte adaptateur **MAC-597**, mais il pourrait également fonctionner avec d'autres cartes.

- **ID du plugin :** `melcloudhome`
- **Version :** `1.0`
- **Auteur :** Daftac
- **Éditeur :** DAFTEC
- **Catégorie :** Bien-être (`wellness`)
- **Prérequis :** Jeedom `4.4` ou supérieur, Python 3 (`python3-venv`)

---

## Fonctionnalités principales

- **Découverte et synchronisation automatique** des unités intérieures associées à votre compte MELCloud Home.
- **Démon Python local dédié** (`climaird.py` sur `127.0.0.1:55089`) assurant le rafraîchissement périodique et le retour d'état immédiat vers Jeedom.
- **Commandes complètes par unité :**
  - **Informations :** Connecté (`is_alive`), RSSI (`rssi`), État (`power_state`), Température ambiante (`room_temp`), Consigne Info (`set_temp`, visible par défaut), Vitesse actuelle (`actual_fan_speed`), Volet horizontal (`vane_horizontal_direction`), Volet vertical (`vane_vertical_direction`), Mode courant (`operation_mode`), Ventilation courante (`set_fan_speed`), ainsi que les paramètres étendus exposés par l'unité.
  - **Actions :** Allumer (`on`), Éteindre (`off`), Consigne (`set_temp_cmd` 16–30 °C par pas de 0,5 °C), ajustement rapide **T -0.5°C** et **T +0.5°C** avec cumul des appuis successifs, sélection du mode (`Auto`, `Froid`, `Chaud`, `Déshumidification`, `Ventilation`), de la vitesse de ventilation et de l'orientation des volets horizontal et vertical, plus Rafraîchir (`refresh`).
- **Tuile Dashboard dédiée (`melcloudhome_eq`)** avec affichage clair de la température, de la consigne et des contrôles rapides.

---

## Installation et configuration

1. **Installation du plugin :** importez l'archive ZIP dans Jeedom (**Réglages → Système → Plugins → Ajouter**) ou installez-le depuis GitHub / le Market Jeedom, puis activez le plugin.
2. **Dépendances Python :** dans la page de configuration du plugin **MelcloudHome**, vérifiez que le bloc **Dépendances** est au statut **OK** (cliquez sur **Relancer** si nécessaire pour créer l'environnement virtuel Python et installer `aiomelcloudhome`).
3. **Identifiants MELCloud Home :** renseignez votre **Email MelcloudHome** et votre **Mot de passe MelcloudHome**, ajustez si besoin le port local du démon (`55089` par défaut) et l'intervalle de polling (`60` secondes par défaut), puis cliquez sur **Sauvegarder**.
4. **Démarrage du démon :** activez la gestion automatique et démarrez le démon.
5. **Synchronisation des équipements :** ouvrez **Plugins → Bien-être → MelcloudHome** et cliquez sur **Synchroniser** pour créer automatiquement vos climatiseurs.

---

## Documentation et licences

- Documentation complète : [`docs/fr_FR/index.md`](docs/fr_FR/index.md)
- Journal des modifications : [`docs/fr_FR/changelog.md`](docs/fr_FR/changelog.md)
- Dépendances tierces et mentions légales : [`NOTICE.txt`](NOTICE.txt) et [`LICENSES/aiomelcloudhome-MIT.txt`](LICENSES/aiomelcloudhome-MIT.txt)
