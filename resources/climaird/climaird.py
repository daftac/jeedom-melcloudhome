# MelcloudHome Jeedom Daemon
# Uses aiomelcloudhome (Copyright (c) 2026 Erwin Douna, MIT License - see LICENSES/aiomelcloudhome-MIT.txt).
#!/usr/bin/env python3
import argparse
import asyncio
import fcntl
import inspect
import json
import logging
import os
import signal
import time
from contextlib import asynccontextmanager
from enum import Enum
from pathlib import Path
from typing import Any

import aiohttp
from aiohttp import web
import aiomelcloudhome as _aiomch

try:
    from aiomelcloudhome import MELCloudHome as MelcloudHome
except ImportError:
    try:
        from aiomelcloudhome import MelcloudHome as MelcloudHome
    except ImportError:
        MelcloudHome = next(
            (getattr(_aiomch, attr) for attr in dir(_aiomch) if "cloud" in attr.lower() and isinstance(getattr(_aiomch, attr), type)),
            None,
        )
        if MelcloudHome is None:
            raise ImportError(f"Cannot locate MELCloudHome client class in {getattr(_aiomch, '__file__', 'aiomelcloudhome')}")

PYDANTIC_SKIP_ATTRS = frozenset({
    "id",
    "name",
    "given_display_name",
    "givenDisplayName",
    "settings",
    "capabilities",
    "model_fields",
    "model_computed_fields",
    "model_config",
    "model_extra",
    "model_fields_set",
})

OPERATION_MODE_MAP = {
    "auto": "Automatic",
    "automatic": "Automatic",
    "cool": "Cool",
    "froid": "Cool",
    "heat": "Heat",
    "chaud": "Heat",
    "dry": "Dry",
    "deshumidification": "Dry",
    "déshumidification": "Dry",
    "fan": "Fan",
    "ventilation": "Fan",
}

FAN_SPEED_MAP = {
    "off": "Off",
    "0": "Off",
    "silencieux": "Off",
    "silent": "Off",
    "auto": "Auto",
    "one": "One",
    "1": "One",
    "two": "Two",
    "2": "Two",
    "three": "Three",
    "3": "Three",
    "four": "Four",
    "4": "Four",
    "five": "Five",
    "5": "Five",
}

VANE_HORIZONTAL_MAP = {
    "auto": "Auto",
    "automatic": "Auto",
    "swing": "Swing",
    "balayage": "Swing",
    "left": "Left",
    "gauche": "Left",
    "leftcentre": "LeftCentre",
    "left_centre": "LeftCentre",
    "left center": "LeftCentre",
    "centre gauche": "LeftCentre",
    "centre": "Centre",
    "center": "Centre",
    "rightcentre": "RightCentre",
    "right_centre": "RightCentre",
    "right center": "RightCentre",
    "centre droit": "RightCentre",
    "right": "Right",
    "droite": "Right",
    "stop": "Auto",
    "stopped": "Auto",
    "arret": "Auto",
    "arrêt": "Auto",
}

VANE_VERTICAL_MAP = {
    "auto": "Auto",
    "automatic": "Auto",
    "swing": "Swing",
    "balayage": "Swing",
    "one": "One",
    "1": "One",
    "position 1": "One",
    "two": "Two",
    "2": "Two",
    "position 2": "Two",
    "three": "Three",
    "3": "Three",
    "position 3": "Three",
    "four": "Four",
    "4": "Four",
    "position 4": "Four",
    "five": "Five",
    "5": "Five",
    "position 5": "Five",
    "stop": "Auto",
    "stopped": "Auto",
    "arret": "Auto",
    "arrêt": "Auto",
}


def _clean_val(val: Any) -> Any:
    if isinstance(val, Enum):
        return val.name if hasattr(val, "name") and val.name else val.value
    return val


def _settings_map(unit: Any) -> dict[str, Any]:
    raw_settings = getattr(unit, "settings", None)
    result: dict[str, Any] = {}
    if isinstance(raw_settings, dict):
        for k, v in raw_settings.items():
            result[str(k)] = _clean_val(v)
    elif isinstance(raw_settings, list):
        for item in raw_settings:
            if isinstance(item, dict) and "name" in item:
                result[str(item["name"])] = _clean_val(item.get("value"))
            else:
                name = getattr(item, "name", None)
                if name is not None:
                    result[str(name)] = _clean_val(getattr(item, "value", None))

    for attr in dir(unit):
        if attr.startswith("_") or attr in PYDANTIC_SKIP_ATTRS:
            continue
        try:
            val = getattr(unit, attr)
            if callable(val):
                continue
            if isinstance(val, (str, int, float, bool, Enum)) and val is not None:
                if attr not in result:
                    result[attr] = _clean_val(val)
        except Exception:
            pass
    return result


def _lookup_ci(mapping: dict[str, Any], *keys: str) -> Any:
    lower_map = {str(k).lower().replace("_", ""): v for k, v in mapping.items()}
    for k in keys:
        norm = k.lower().replace("_", "")
        if norm in lower_map and lower_map[norm] is not None and lower_map[norm] != "":
            return lower_map[norm]
    return None


def _parse_bool(val: Any) -> bool:
    val = _clean_val(val)
    if isinstance(val, bool):
        return val
    if isinstance(val, (int, float)):
        return bool(val)
    if isinstance(val, str):
        return val.strip().lower() in ("true", "1", "yes", "on")
    return False


def _parse_float(val: Any) -> float | None:
    val = _clean_val(val)
    if val is None or val == "":
        return None
    try:
        return float(val)
    except (ValueError, TypeError):
        return None


def _parse_str(val: Any) -> str:
    val = _clean_val(val)
    if val is None:
        return ""
    return str(val).strip()


def _normalize_operation_mode(val: Any) -> str:
    s = _parse_str(val)
    if not s:
        return "Automatic"
    return OPERATION_MODE_MAP.get(s.lower(), "Automatic")


def _normalize_fan_speed(val: Any) -> str:
    s = _parse_str(val)
    if not s:
        return "Auto"
    return FAN_SPEED_MAP.get(s.lower(), "Auto")


def _normalize_vane_horizontal(val: Any) -> str:
    s = _parse_str(val)
    if not s:
        return "Auto"
    return VANE_HORIZONTAL_MAP.get(s.lower(), "Auto")


def _normalize_vane_vertical(val: Any) -> str:
    s = _parse_str(val)
    if not s:
        return "Auto"
    return VANE_VERTICAL_MAP.get(s.lower(), "Auto")


def _resolve_loglevel(raw_level: str) -> int:
    s = str(raw_level).strip().upper()
    if s.isdigit():
        val = int(s)
        if val <= 100:
            return logging.DEBUG
        if val <= 200:
            return logging.INFO
        if val <= 300:
            return logging.WARNING
        if val <= 400:
            return logging.ERROR
        return logging.CRITICAL
    mapping = {
        "DEBUG": logging.DEBUG,
        "INFO": logging.INFO,
        "WARNING": logging.WARNING,
        "WARN": logging.WARNING,
        "ERROR": logging.ERROR,
        "CRITICAL": logging.CRITICAL,
    }
    return mapping.get(s, logging.INFO)


def _coerce_enum(value: Any, enum_cls: Any) -> Any:
    if enum_cls is None or not inspect.isclass(enum_cls) or not issubclass(enum_cls, Enum):
        return value
    if isinstance(value, enum_cls):
        return value
    s = str(value).strip()
    if not s:
        return value
    for member in enum_cls:
        if member.name.lower() == s.lower() or str(member.value).lower() == s.lower():
            return member
    return value


class SessionManager:
    def __init__(self, state_path: Path, email: str = "", password: str = "") -> None:
        self.state_path = state_path
        self.lock_path = state_path.with_suffix(".lock")
        self.email = email
        self.password = password

    def _read_state(self) -> dict[str, Any]:
        if not self.state_path.exists():
            return {}
        try:
            return json.loads(self.state_path.read_text(encoding="utf-8"))
        except Exception:
            return {}

    def _save_state_atomic(self, data: dict[str, Any]) -> None:
        self.state_path.parent.mkdir(parents=True, exist_ok=True)
        tmp_path = self.state_path.with_suffix(".tmp")
        tmp_path.write_text(json.dumps(data, indent=2), encoding="utf-8")
        os.chmod(tmp_path, 0o600)
        os.replace(tmp_path, self.state_path)

    def _extract_tokens(self, client: Any, fallback: dict[str, Any]) -> dict[str, Any]:
        access_token = (
            getattr(client, "access_token", None)
            or getattr(client, "_access_token", None)
            or fallback.get("access_token", "")
        )
        refresh_token = (
            getattr(client, "refresh_token", None)
            or getattr(client, "_refresh_token", None)
            or fallback.get("refresh_token", "")
        )
        expires_at = (
            getattr(client, "expires_at", None)
            or getattr(client, "_expires_at", None)
            or (time.time() + 3600)
        )
        return {
            "access_token": access_token,
            "refresh_token": refresh_token,
            "expires_at": float(expires_at),
        }

    @asynccontextmanager
    async def client_session(self):
        self.lock_path.parent.mkdir(parents=True, exist_ok=True)
        with open(self.lock_path, "w", encoding="utf-8") as lock_file:
            fcntl.flock(lock_file, fcntl.LOCK_EX)
            try:
                state = self._read_state()
                async with aiohttp.ClientSession() as http_session:
                    client = None
                    sig = inspect.signature(MelcloudHome.__init__)
                    params = sig.parameters
                    logging.debug("MelcloudHome.__init__ params=%s email_set=%s", list(params.keys()), bool(self.email))

                    if self.email and self.password:
                        kwargs: dict[str, Any] = {}
                        if "email" in params:
                            kwargs["email"] = self.email
                        elif "username" in params:
                            kwargs["username"] = self.email
                        if "password" in params:
                            kwargs["password"] = self.password
                        if "session" in params:
                            kwargs["session"] = http_session
                        client = MelcloudHome(**kwargs)
                        if hasattr(client, "login") and callable(client.login):
                            res = client.login()
                            if inspect.isawaitable(res):
                                await res

                    if client is None and state.get("access_token"):
                        tok_kwargs: dict[str, Any] = {"access_token": state["access_token"]}
                        if "session" in params:
                            tok_kwargs["session"] = http_session
                        client = MelcloudHome(**tok_kwargs)

                    if client is None:
                        raise RuntimeError(
                            "Aucune méthode d'authentification disponible : renseignez l'email et le mot de passe."
                        )

                    if hasattr(client, "__aenter__") and hasattr(client, "__aexit__"):
                        async with client as active_client:
                            updated = self._extract_tokens(active_client, state)
                            if updated.get("access_token") or updated.get("refresh_token"):
                                self._save_state_atomic(updated)
                            yield active_client
                    else:
                        updated = self._extract_tokens(client, state)
                        if updated.get("access_token") or updated.get("refresh_token"):
                            self._save_state_atomic(updated)
                        yield client
            finally:
                fcntl.flock(lock_file, fcntl.LOCK_UN)


class MelcloudDaemon:
    def __init__(self, args: argparse.Namespace) -> None:
        self.args = args
        email = args.email or os.getenv("MELCLOUD_EMAIL", "")
        password = args.password or os.getenv("MELCLOUD_PASSWORD", "")
        self.session_mgr = SessionManager(Path(args.token_file), email=email, password=password)
        self.op_lock = asyncio.Lock()
        self.stop_event = asyncio.Event()
        self.first_auth_done = False

    async def fetch_units_snapshot(self) -> list[dict[str, Any]]:
        units_out: list[dict[str, Any]] = []
        async with self.session_mgr.client_session() as client:
            context = await client.get_context()
            for building in getattr(context, "buildings", []) or []:
                for unit in getattr(building, "air_to_air_units", []) or []:
                    smap = _settings_map(unit)
                    logging.debug("Unité id=%s settings_map=%s", getattr(unit, "id", None), smap)
                    power_raw = _lookup_ci(smap, "Power", "power")
                    room_raw = _lookup_ci(smap, "RoomTemperature", "room_temperature", "roomTemperature")
                    set_raw = _lookup_ci(smap, "SetTemperature", "set_temperature", "setTemperature")
                    mode_raw = _lookup_ci(smap, "OperationMode", "operation_mode", "operationMode")
                    fan_raw = _lookup_ci(smap, "SetFanSpeed", "set_fan_speed", "setFanSpeed", "FanSpeed", "fanSpeed")
                    actual_fan_raw = _lookup_ci(smap, "ActualFanSpeed", "actual_fan_speed", "actualFanSpeed")
                    vane_h_raw = _lookup_ci(smap, "VaneHorizontalDirection", "vane_horizontal_direction", "vaneHorizontalDirection")
                    vane_v_raw = _lookup_ci(smap, "VaneVerticalDirection", "vane_vertical_direction", "vaneVerticalDirection")
                    rssi_raw = _lookup_ci(smap, "rssi", "Rssi", "RSSI")
                    conn_raw = _lookup_ci(smap, "is_connected", "isConnected", "IsConnected")
                    err_raw = _lookup_ci(smap, "is_in_error", "isInError", "IsInError")
                    is_alive = _parse_bool(conn_raw) if conn_raw is not None else (not _parse_bool(err_raw))
                    name = (
                        getattr(unit, "given_display_name", None)
                        or getattr(unit, "givenDisplayName", None)
                        or getattr(unit, "name", "")
                    )
                    units_out.append(
                        {
                            "id": str(unit.id),
                            "name": _parse_str(name),
                            "is_alive": is_alive,
                            "power": _parse_bool(power_raw),
                            "room_temp": _parse_float(room_raw),
                            "set_temp": _parse_float(set_raw),
                            "operation_mode": _normalize_operation_mode(mode_raw),
                            "set_fan_speed": _normalize_fan_speed(fan_raw),
                            "actual_fan_speed": _parse_str(actual_fan_raw),
                            "vane_horizontal_direction": _normalize_vane_horizontal(vane_h_raw),
                            "vane_vertical_direction": _normalize_vane_vertical(vane_v_raw),
                            "rssi": _parse_float(rssi_raw),
                            "is_connected": _parse_bool(conn_raw),
                            "is_in_error": _parse_bool(err_raw),
                            "timezone": _parse_str(_lookup_ci(smap, "time_zone", "timeZone")),
                            "all_settings": smap,
                        }
                    )
        return units_out

    async def push_to_jeedom(self, units: list[dict[str, Any]], auto_add: bool = False) -> None:
        if not self.args.callback_url or not units:
            return
        sep = "&" if "?" in self.args.callback_url else "?"
        url = f"{self.args.callback_url}{sep}apikey={self.args.apikey}"
        async with aiohttp.ClientSession(timeout=aiohttp.ClientTimeout(total=15)) as http:
            async with http.post(url, json={"units": units, "auto_add": auto_add}) as resp:
                resp.raise_for_status()

    async def poll_loop(self) -> None:
        while not self.stop_event.is_set():
            try:
                async with self.op_lock:
                    units = await self.fetch_units_snapshot()
                    auto_add = not self.first_auth_done
                    await self.push_to_jeedom(units, auto_add=auto_add)
                    self.first_auth_done = True
                    logging.debug(
                        "Snapshot MelcloudHome poussé (%d unité(s), auto_add=%s).",
                        len(units),
                        auto_add,
                    )
            except Exception as exc:
                logging.error("Erreur boucle polling MelcloudHome: %s", exc)
            try:
                await asyncio.wait_for(self.stop_event.wait(), timeout=self.args.poll_interval)
            except asyncio.TimeoutError:
                pass

    async def _send_ata_command(self, client: Any, unit_id: str, kwargs: dict[str, Any]) -> Any:
        sig = inspect.signature(client.control_ata_unit)
        params = sig.parameters
        logging.debug("Signature control_ata_unit: %s | kwargs reçus: %s", sig, kwargs)

        call_kwargs: dict[str, Any] = {}
        if "power" in kwargs and "power" in params:
            call_kwargs["power"] = bool(kwargs["power"])

        if "set_temperature" in kwargs and "set_temperature" in params:
            call_kwargs["set_temperature"] = float(kwargs["set_temperature"])

        if "operation_mode" in kwargs and "operation_mode" in params:
            mode_norm = _normalize_operation_mode(kwargs["operation_mode"])
            if mode_norm:
                ann = params["operation_mode"].annotation
                call_kwargs["operation_mode"] = _coerce_enum(mode_norm, ann)

        if "set_fan_speed" in kwargs and "set_fan_speed" in params:
            ann = params["set_fan_speed"].annotation
            fan_norm = _normalize_fan_speed(kwargs["set_fan_speed"])
            call_kwargs["set_fan_speed"] = _coerce_enum(fan_norm, ann)

        if "vane_horizontal_direction" in kwargs and "vane_horizontal_direction" in params:
            ann = params["vane_horizontal_direction"].annotation
            vh_norm = _normalize_vane_horizontal(kwargs["vane_horizontal_direction"])
            call_kwargs["vane_horizontal_direction"] = _coerce_enum(vh_norm, ann)

        if "vane_vertical_direction" in kwargs and "vane_vertical_direction" in params:
            ann = params["vane_vertical_direction"].annotation
            vv_norm = _normalize_vane_vertical(kwargs["vane_vertical_direction"])
            call_kwargs["vane_vertical_direction"] = _coerce_enum(vv_norm, ann)

        logging.debug("Appel control_ata_unit(unit_id=%r, **%r)", unit_id, call_kwargs)
        res = client.control_ata_unit(unit_id, **call_kwargs)
        if inspect.isawaitable(res):
            res = await res
        logging.debug("Résultat control_ata_unit: %r", res)
        return res

    async def handle_command(self, request: web.Request) -> web.Response:
        try:
            body = await request.json()
            logging.debug("POST /command reçu: %s", body)
            unit_id = body.get("unit_id")
            if not unit_id:
                return web.json_response({"ok": False, "error": "unit_id requis"}, status=400)

            kwargs: dict[str, Any] = {}
            if "power" in body:
                kwargs["power"] = bool(body["power"])
            if "set_temperature" in body:
                kwargs["set_temperature"] = float(body["set_temperature"])
            if "operation_mode" in body:
                mode_norm = _normalize_operation_mode(body["operation_mode"])
                if mode_norm:
                    kwargs["operation_mode"] = mode_norm
            if "set_fan_speed" in body:
                kwargs["set_fan_speed"] = _normalize_fan_speed(body["set_fan_speed"])
            if "vane_horizontal_direction" in body:
                kwargs["vane_horizontal_direction"] = _normalize_vane_horizontal(body["vane_horizontal_direction"])
            if "vane_vertical_direction" in body:
                kwargs["vane_vertical_direction"] = _normalize_vane_vertical(body["vane_vertical_direction"])

            if not kwargs:
                return web.json_response({"ok": False, "error": "Aucun paramètre de commande"}, status=400)

            async with self.op_lock:
                async with self.session_mgr.client_session() as client:
                    result = await self._send_ata_command(client, str(unit_id), kwargs)
            logging.info("Commande exécutée sur %s: %s (résultat=%r)", unit_id, kwargs, result)
            return web.json_response({"ok": True, "result": str(result) if result is not None else None})
        except Exception as exc:
            logging.exception("Erreur détaillée exécution commande: %s", exc)
            return web.json_response({"ok": False, "error": str(exc)}, status=500)

    async def handle_sync(self, request: web.Request) -> web.Response:
        try:
            do_push = True
            try:
                body = await request.json()
                if isinstance(body, dict) and "push" in body:
                    do_push = bool(body["push"])
            except Exception:
                pass

            async with self.op_lock:
                units = await self.fetch_units_snapshot()
                if do_push:
                    await self.push_to_jeedom(units, auto_add=False)
            return web.json_response({"ok": True, "units": units})
        except Exception as exc:
            logging.exception("Erreur synchronisation unités: %s", exc)
            return web.json_response({"ok": False, "error": str(exc)}, status=500)

    async def start(self) -> None:
        pid_path = Path(self.args.pid_file)
        pid_path.parent.mkdir(parents=True, exist_ok=True)
        pid_path.write_text(str(os.getpid()), encoding="utf-8")

        app = web.Application()
        app.router.add_post("/command", self.handle_command)
        app.router.add_post("/sync", self.handle_sync)

        runner = web.AppRunner(app)
        await runner.setup()
        site = web.TCPSite(runner, self.args.host, self.args.port)
        await site.start()
        logging.info("Démon climaird en écoute sur http://%s:%d", self.args.host, self.args.port)

        poll_task = asyncio.create_task(self.poll_loop())
        await self.stop_event.wait()
        poll_task.cancel()
        await asyncio.gather(poll_task, return_exceptions=True)
        await runner.cleanup()
        if pid_path.exists():
            pid_path.unlink()


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Démon MelcloudHome pour Jeedom")
    parser.add_argument("--host", default="127.0.0.1")
    parser.add_argument("--port", type=int, default=55089)
    parser.add_argument("--token-file", required=True)
    parser.add_argument("--pid-file", required=True)
    parser.add_argument("--poll-interval", type=int, default=60)
    parser.add_argument("--callback-url", default="")
    parser.add_argument("--apikey", default="")
    parser.add_argument("--email", default="")
    parser.add_argument("--password", default="")
    parser.add_argument("--loglevel", default="info")
    return parser.parse_args()


def main() -> None:
    args = parse_args()
    level = _resolve_loglevel(args.loglevel)
    logging.basicConfig(level=level, format="[%(asctime)s] [%(levelname)s] %(message)s")
    logging.debug("Démarrage démon avec loglevel=%r (résolu=%d)", args.loglevel, level)
    daemon = MelcloudDaemon(args)
    loop = asyncio.new_event_loop()
    asyncio.set_event_loop(loop)

    def _shutdown(*_sig: Any) -> None:
        daemon.stop_event.set()

    for sig in (signal.SIGTERM, signal.SIGINT):
        loop.add_signal_handler(sig, _shutdown)

    try:
        loop.run_until_complete(daemon.start())
    finally:
        loop.close()


if __name__ == "__main__":
    main()
