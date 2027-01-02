"""Das Passwort des Demo-Kontos — gelesen aus `server/demo_lib.php`.

Warum es nur dort steht: Kopf von `demo-zugang.mjs`.
"""
from __future__ import annotations

import pathlib
import re

_QUELLE = pathlib.Path(__file__).resolve().parents[2] / "server" / "demo_lib.php"
_TREFFER = re.search(r"^const DEMO_PASSWORT = '([^']+)';", _QUELLE.read_text("utf-8"), re.M)
if not _TREFFER:
    raise RuntimeError("`DEMO_PASSWORT` steht nicht in server/demo_lib.php.")

DEMO_PASSWORT: str = _TREFFER.group(1)
