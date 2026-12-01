# Changelog — MelcloudHome

## Version 1.0 (2026-12-01)

- **Initial release of MelcloudHome** (Author: **Daftac**, Editor: **DAFTEC**) for **Mitsubishi Electric** equipment via **MELCloud Home** (validated with **MAC-597**).
- **Local Python daemon (`climaird.py`):** authentication, persistent token state, configurable cloud polling, and Jeedom callback synchronization (`jeeMelcloudHome.php`).
- **Automated Python dependency management:** isolated virtual environment in `resources/climaird/venv`.
- **Dashboard & commands:** default visibility for **Target Temperature Info** (`set_temp`), `tile` templates on **RSSI**, **Temperature**, and **Target Temperature Info**, cumulative **T -0.5°C** / **T +0.5°C** buttons, and full mode/fan/vane controls.
