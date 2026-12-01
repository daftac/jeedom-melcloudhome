# Documentation MelcloudHome

## Présentation

**MelcloudHome** est la nouvelle version de connexion aux équipements de la marque **Mitsubishi Electric** dans Jeedom.  
Pour le moment, le plugin a été validé avec la carte adaptateur **MAC-597**, mais il pourrait également fonctionner avec d'autres cartes.

---

## Prérequis

- **Jeedom** version `4.4` ou supérieure.
- **Python 3** avec le module `venv` disponible sur le système (`python3-venv`).
- Un compte **MELCloud Home** actif avec vos équipements déjà appairés.

---

## Installation et dépendances

1. Installez et activez le plugin **MelcloudHome** depuis **Réglages → Système → Plugins**.
2. Sur la page de configuration du plugin, contrôlez l'état du bloc **Dépendances** :
   - L'installation crée automatiquement un environnement isolé dans `resources/climaird/venv` et installe les bibliothèques requises (`aiohttp`, `httpx`, `aiomelcloudhome`).
   - Si le statut n'est pas **OK**, cliquez sur **Relancer** et attendez la fin de l'installation (suivi possible dans le log `melcloudhome_update`).

---

## Configuration du plugin

Dans **Réglages → Système → Plugins → MelcloudHome** :

- **Email MelcloudHome :** adresse e-mail de votre compte MELCloud Home.
- **Mot de passe MelcloudHome :** mot de passe associé à votre compte MELCloud Home.
- **Port HTTP local du démon :** port local utilisé pour la communication interne entre Jeedom et le démon Python (`55089` par défaut).
- **Intervalle de polling (secondes) :** fréquence d'interrogation du cloud MELCloud Home (`60` secondes par défaut, minimum `10` secondes).

Cliquez sur **Sauvegarder**, puis vérifiez que la **Gestion automatique** du démon est activée et cliquez sur **Démarrer** si nécessaire.

---

## Synchronisation et équipements

1. Allez dans **Plugins → Bien-être → MelcloudHome**.
2. Cliquez sur le bouton **Synchroniser** : le plugin interroge votre compte MELCloud Home et crée automatiquement un équipement Jeedom pour chaque unité détectée (identifiée par son `unit_id`).
3. Attribuez un **Objet parent** à chaque climatiseur, vérifiez qu'il est **Actif** et **Visible**, puis cliquez sur **Sauvegarder**.

---

## Commandes disponibles

### Commandes d'information

| Nom | Logical ID | Type | Description |
| :--- | :--- | :--- | :--- |
| **Connecté** | `is_alive` | Binaire | Indique si l'unité est joignable sur le cloud. |
| **RSSI** | `rssi` | Numérique (`dBm`) | Niveau de signal Wi-Fi de l'interface (widget `tile`). |
| **Etat** | `power_state` | Binaire | État marche (`1`) / arrêt (`0`) de l'unité. |
| **Temperature** | `room_temp` | Numérique (`°C`) | Température ambiante mesurée par la sonde (widget `tile`). |
| **Consigne Info** | `set_temp` | Numérique (`°C`) | Température de consigne actuelle, visible par défaut (widget `tile`). |
| **Vitesse actuelle** | `actual_fan_speed` | Autre | Vitesse réelle de ventilation remontée par l'unité. |
| **Volet horizontal** | `vane_horizontal_direction` | Autre | Position actuelle du volet horizontal. |
| **Volet vertical** | `vane_vertical_direction` | Autre | Position actuelle du volet vertical. |
| **Mode courant** | `operation_mode` | Autre | Mode de fonctionnement actif (`Automatic`, `Cool`, `Heat`, `Dry`, `Fan`). |
| **Ventilation courante** | `set_fan_speed` | Autre | Vitesse de ventilation configurée (`Auto`, `Off`, `One` à `Five`). |

### Commandes d'action

| Nom | Logical ID | Type | Description |
| :--- | :--- | :--- | :--- |
| **Allumer** | `on` | Défaut | Met l'unité en marche. |
| **Eteindre** | `off` | Défaut | Éteint l'unité. |
| **Consigne** | `set_temp_cmd` | Curseur (`16` à `30 °C`, pas `0,5`) | Définit directement la température de consigne. |
| **T -0.5°C** | `temp_minus` | Défaut | Diminue la consigne de `0,5 °C` (cumul automatique lors d'appuis rapprochés). |
| **T +0.5°C** | `temp_plus` | Défaut | Augmente la consigne de `0,5 °C` (cumul automatique lors d'appuis rapprochés). |
| **Définir mode** | `set_operation_mode_cmd` | Liste | Sélectionne le mode (`Auto`, `Froid`, `Chaud`, `Déshumidification`, `Ventilation`). |
| **Définir ventilation** | `set_fan_speed_cmd` | Liste | Sélectionne la vitesse (`Auto`, `Silencieux`, `Vitesse 1` à `Vitesse 5`). |
| **Définir volet horizontal** | `set_vane_horizontal_cmd` | Liste | Règle l'orientation horizontale (`Auto`, `Balayage`, `Gauche`, `Centre gauche`, `Centre`, `Centre droit`, `Droite`). |
| **Définir volet vertical** | `set_vane_vertical_cmd` | Liste | Règle l'orientation verticale (`Auto`, `Balayage`, `Position 1` à `Position 5`). |
| **Rafraichir** | `refresh` | Défaut | Force la mise à jour immédiate de l'état de l'unité. |

---

## Dépannage

- **Le démon ne démarre pas :** vérifiez dans la configuration du plugin que les **Dépendances** sont bien au statut **OK** et que votre email et mot de passe MELCloud Home sont enregistrés. Consultez les logs `melcloudhome` et `climaird` en niveau `Debug` pour identifier l'erreur précise.
- **Port déjà utilisé :** si le port `55089` est occupé par un autre service local, modifiez le **Port HTTP local du démon** dans la configuration du plugin, sauvegardez et redémarrez le démon.
- **L'icône du plugin ne s'actualise pas après une mise à jour :** forcez le rechargement du cache navigateur avec `Ctrl + F5`.
