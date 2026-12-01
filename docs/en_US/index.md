# MelcloudHome Documentation

## Overview

**MelcloudHome** connects **Mitsubishi Electric** HVAC equipment to **Jeedom** (`4.4+`).  
The plugin has currently been validated with the **MAC-597** adapter interface and may also work with other compatible interfaces.

---

## Requirements

- **Jeedom** `4.4` or higher.
- **Python 3** with `venv` support (`python3-venv`).
- An active **MELCloud Home** account with your units already paired.

---

## Installation & Dependencies

1. Install and enable the **MelcloudHome** plugin from **Settings → System → Plugins**.
2. Open the plugin configuration page and verify that **Dependencies** status is **OK** (click **Restart** if needed to build `resources/climaird/venv` and install `aiohttp`, `httpx`, and `aiomelcloudhome`).

---

## Configuration

In **Settings → System → Plugins → MelcloudHome**:

- **MelcloudHome Email:** your MELCloud Home account email.
- **MelcloudHome Password:** your MELCloud Home account password.
- **Daemon Local HTTP Port:** local loopback port used between Jeedom and the Python daemon (default: `55089`).
- **Polling Interval (seconds):** cloud polling period (default: `60` seconds, minimum `10` seconds).

Save the configuration, enable automatic daemon management, and start the daemon.

---

## Synchronization & Commands

1. Navigate to **Plugins → Wellness → MelcloudHome**.
2. Click **Sync** to automatically discover and create Jeedom devices for your MELCloud Home units.
3. Each device exposes status info commands (`is_alive`, `rssi`, `power_state`, `room_temp`, `set_temp`, `actual_fan_speed`, `vane_horizontal_direction`, `vane_vertical_direction`, `operation_mode`, `set_fan_speed`) and action commands (`on`, `off`, `set_temp_cmd`, `T -0.5°C`, `T +0.5°C`, `set_operation_mode_cmd`, `set_fan_speed_cmd`, `set_vane_horizontal_cmd`, `set_vane_vertical_cmd`, `refresh`).
