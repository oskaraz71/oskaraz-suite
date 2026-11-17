#!/usr/bin/env python3
"""Read-only Joomla copy scanner. Uses only the Python standard library."""

from __future__ import annotations

import argparse
import hashlib
import html
import json
import os
import re
import stat
import sys
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path
from xml.etree import ElementTree

VERSION = "0.1.0"
RISK_DIRS = ("images", "media", "tmp", "cache", "administrator/cache", ".well-known")
PHP_EXTENSIONS = {".php", ".php3", ".php4", ".php5", ".php7", ".php8", ".phtml", ".phar", ".phps"}
SKIP_HASH_DIRS = {".git", ".svn"}
MAX_CODE_BYTES = 512 * 1024

RULES = [
    ("encoded_execution", "critical", re.compile(rb"(?:eval|assert)\s*\(\s*(?:base64_decode|gzinflate|str_rot13)\s*\(", re.I)),
    ("command_execution", "critical", re.compile(rb"(?:shell_exec|passthru|proc_open|popen)\s*\(", re.I)),
    ("dynamic_eval", "high", re.compile(rb"\beval\s*\(", re.I)),
    ("encoded_payload", "high", re.compile(rb"\b(?:base64_decode|gzinflate)\s*\(", re.I)),
    ("variable_function", "medium", re.compile(rb"\$[A-Za-z_][A-Za-z0-9_]*\s*\(\s*\$", re.I)),
    ("long_base64_blob", "high", re.compile(rb"[A-Za-z0-9+/]{800,}={0,2}")),
]


class Scanner:
    def __init__(self, root: Path, baseline: dict | None = None, backup_date: str | None = None, backup_max_age_days: int = 7, max_files: int = 0):
        self.root = root.resolve()
        self.baseline = baseline or {}
        self.findings: list[dict] = []
        self.hashes: dict[str, dict] = {}
        self.inventory: list[dict] = []
        self.errors: list[str] = []
        self.stats = Counter()
        self.backup_date = backup_date
        self.backup_max_age_days = backup_max_age_days
        self.max_files = max_files
        self.limited = False

    def run(self) -> dict:
        self._validate_root()
        self._walk()
        self._inventory_extensions()
        self._check_guards()
        self._compare_baseline()
        self._check_joomla_version()
        self._check_backup_age()
        counts = Counter(item["severity"] for item in self.findings)
        score = max(0, 100 - counts["critical"] * 25 - counts["high"] * 10 - counts["medium"] * 4 - counts["low"])
        order = {"critical": 4, "high": 3, "medium": 2, "low": 1, "info": 0}
        self.findings.sort(key=lambda item: (-order[item["severity"]], item["path"], item["rule"]))
        return {
            "schema": "osecurity-copy-scan-1",
            "scannerVersion": VERSION,
            "generatedAt": datetime.now(timezone.utc).isoformat(),
            "root": str(self.root),
            "readOnly": True,
            "limited": self.limited,
            "score": score,
            "scoreProvisional": self.limited,
            "counts": dict(counts),
            "stats": dict(self.stats),
            "findings": self.findings,
            "inventory": self.inventory,
            "files": self.hashes,
            "errors": self.errors,
        }

    def _validate_root(self) -> None:
        if not self.root.is_dir():
            raise ValueError(f"Not a directory: {self.root}")
        if not (self.root / "configuration.php").is_file() or not (self.root / "administrator").is_dir():
            self._add("medium", "joomla_root_unconfirmed", ".", "Nerasti visi Joomla šakninio katalogo požymiai.")

    def _walk(self) -> None:
        for current, dirs, files in os.walk(self.root, followlinks=False):
            current_path = Path(current)
            dirs[:] = [name for name in dirs if name not in SKIP_HASH_DIRS]
            for name in dirs:
                path = current_path / name
                if path.is_symlink():
                    self._add("medium", "symlink_directory", self._rel(path), "Patvirtinkite, kad nuorodos tikslas yra patikimas ir numatytas.")
                self._check_mode(path, directory=True)
            for name in files:
                if self.max_files and self.stats["filesSeen"] >= self.max_files:
                    self.limited = True
                    return
                path = current_path / name
                self.stats["filesSeen"] += 1
                if self.stats["filesSeen"] % 1000 == 0:
                    print(f"OSecurity: {self.stats['filesSeen']} files...", file=sys.stderr, flush=True)
                try:
                    if path.is_symlink():
                        self._add("medium", "symlink_file", self._rel(path), "Patvirtinkite, kad nuorodos tikslas yra patikimas.")
                        continue
                    self._scan_file(path)
                except (OSError, PermissionError) as exc:
                    self.errors.append(f"{self._rel(path)}: {exc}")

    def _scan_file(self, path: Path) -> None:
        rel = self._rel(path)
        extension = path.suffix.lower()
        self._check_mode(path, directory=False)
        digest = hashlib.sha256()
        with path.open("rb") as stream:
            while chunk := stream.read(1024 * 1024):
                digest.update(chunk)
        info = path.stat()
        self.hashes[rel] = {"sha256": digest.hexdigest(), "size": info.st_size}
        self.stats["bytesHashed"] += info.st_size

        lower_rel = rel.lower()
        risky = any(lower_rel == item or lower_rel.startswith(item + "/") for item in RISK_DIRS)
        if extension in PHP_EXTENSIONS:
            self.stats["phpFiles"] += 1
            expected_cache = self._is_expected_joomla_cache(path, lower_rel)
            if risky and not expected_cache:
                severity = "critical" if lower_rel.startswith(".well-known/") else "high"
                self._add(severity, "php_in_risky_directory", rel, "Sutikrinkite su patikima kopija; automatiškai netrinkite.")
            self._scan_php(path, rel)

        if re.search(r"(?i)(?:accesson|lindex|inccbdb4f|tmp[0-9a-f]{5,}index|[0-9a-f]{7,}index)\.php$", name_only(rel)):
            self._add("critical", "known_incident_filename", rel, "Izoliuokite kopiją ir atlikite incidento analizę.")
        if re.search(r"(?i)(?:configuration.*\.(?:bak|old|orig|save)|\.(?:sql|sql\.gz))$", rel):
            self._add("high", "sensitive_backup", rel, "Laikykite už viešo katalogo ribų.")

    def _scan_php(self, path: Path, rel: str) -> None:
        with path.open("rb") as stream:
            content = stream.read(MAX_CODE_BYTES)
        matched = set()
        for rule, severity, pattern in RULES:
            if pattern.search(content) and rule not in matched:
                matched.add(rule)
                self._add(severity, rule, rel, "Peržiūrėkite kontekstą ir palyginkite su oficialiu plėtinio paketu.")

    def _is_expected_joomla_cache(self, path: Path, lower_rel: str) -> bool:
        if not (lower_rel.startswith("cache/") or lower_rel.startswith("administrator/cache/")):
            return False
        if lower_rel in {"administrator/cache/autoload_psr4.php", "cache/autoload_psr4.php"}:
            return True
        try:
            with path.open("rb") as stream:
                prefix = stream.read(96)
            serialized = prefix.startswith(b'<?php die("Access Denied"); ?>#x#') or prefix.startswith(b"<?php die('Access Denied'); ?>#x#")
            language_cache = "/language/" in lower_rel and bool(re.search(r"\.ini\.\d+\.php$", lower_rel)) and b"defined('_JEXEC') or die;" in prefix
            return serialized or language_cache
        except OSError:
            return False

    def _check_mode(self, path: Path, directory: bool) -> None:
        if os.name == "nt":
            return
        mode = stat.S_IMODE(path.stat().st_mode)
        if mode & stat.S_IWOTH:
            expected = "0755" if directory else "0644"
            self._add("critical", "world_writable", self._rel(path), f"Leidimai {mode:04o}; įprasta saugi reikšmė {expected}.")

    def _check_guards(self) -> None:
        for relative in ("images", "media"):
            directory = self.root / relative
            if not directory.is_dir():
                continue
            guard = directory / ".htaccess"
            text = guard.read_text("utf-8", errors="replace") if guard.is_file() else ""
            if not re.search(r"FilesMatch[^>]*(?:php|phtml|phar).*Require\s+all\s+denied", text, re.I | re.S):
                self._add("medium", "missing_php_execution_guard", relative + "/.htaccess", "Apache/LiteSpeed aplinkoje uždrauskite PHP vykdymą ir patikrinkite 403 atsaką.")

    def _inventory_extensions(self) -> None:
        patterns = (
            "administrator/components/*/*.xml", "components/*/*.xml", "plugins/*/*/*.xml",
            "modules/*/*.xml", "administrator/modules/*/*.xml", "templates/*/templateDetails.xml",
            "administrator/templates/*/templateDetails.xml",
        )
        seen = set()
        for pattern in patterns:
            for manifest in self.root.glob(pattern):
                rel = self._rel(manifest)
                if rel in seen:
                    continue
                seen.add(rel)
                try:
                    tree = ElementTree.parse(manifest)
                    node = tree.getroot()
                    if node.tag != "extension":
                        continue
                    self.inventory.append({
                        "path": rel, "type": node.attrib.get("type", ""),
                        "name": (node.findtext("name") or "").strip(),
                        "version": (node.findtext("version") or "").strip(),
                        "author": (node.findtext("author") or "").strip(),
                    })
                except (ElementTree.ParseError, OSError) as exc:
                    self.errors.append(f"{rel}: manifest: {exc}")

    def _check_joomla_version(self) -> None:
        version_file = self.root / "libraries/src/Version.php"
        if not version_file.is_file():
            return
        text = version_file.read_text("utf-8", errors="replace")
        values = dict(re.findall(r"public const\s+(MAJOR_VERSION|MINOR_VERSION|PATCH_VERSION)\s*=\s*([^;]+);", text))
        version = ".".join(re.sub(r"[^0-9]", "", values.get(key, "")) for key in ("MAJOR_VERSION", "MINOR_VERSION", "PATCH_VERSION"))
        if version != "..":
            self.stats["joomlaVersion"] = version

    def _compare_baseline(self) -> None:
        baseline_files = self.baseline.get("files", {}) if isinstance(self.baseline, dict) else {}
        if not baseline_files:
            return
        for rel, current in self.hashes.items():
            old = baseline_files.get(rel)
            if old is None:
                self._add("medium", "file_added_since_baseline", rel, "Patvirtinkite pakeitimo kilmę.")
            elif old.get("sha256") != current["sha256"]:
                self._add("high", "file_changed_since_baseline", rel, "Sutikrinkite su teisėtu atnaujinimu arba patikima kopija.")
        for rel in baseline_files.keys() - self.hashes.keys():
            self._add("medium", "file_missing_since_baseline", rel, "Patvirtinkite, ar failas pašalintas teisėtai.")

    def _check_backup_age(self) -> None:
        if not self.backup_date:
            self._add("low", "backup_date_unknown", "backup", "Nurodykite paskutinės patvirtintos kopijos datą su --backup-date.")
            return
        try:
            value = self.backup_date.replace("Z", "+00:00")
            saved = datetime.fromisoformat(value)
            if saved.tzinfo is None:
                saved = saved.replace(tzinfo=timezone.utc)
            age = max(0, (datetime.now(timezone.utc) - saved.astimezone(timezone.utc)).days)
            self.stats["backupAgeDays"] = age
            self.stats["lastBackupAt"] = saved.isoformat()
            if age > self.backup_max_age_days:
                self._add("high", "backup_too_old", "backup", f"Kopijai {age} d.; nustatyta riba {self.backup_max_age_days} d. Sukurkite ir patikrinkite naują kopiją.")
        except ValueError:
            self._add("medium", "backup_date_invalid", "backup", "Naudokite ISO datą, pvz. 2026-09-01T17:57:00+03:00.")

    def _rel(self, path: Path) -> str:
        return path.relative_to(self.root).as_posix() or "."

    def _add(self, severity: str, rule: str, path: str, recommendation: str) -> None:
        self.findings.append({"severity": severity, "rule": rule, "path": path, "recommendation": recommendation})


def name_only(path: str) -> str:
    return path.rsplit("/", 1)[-1]


def render_html(report: dict) -> str:
    rows = []
    for item in report["findings"]:
        rows.append("<tr><td><span class='sev %s'>%s</span></td><td>%s</td><td><code>%s</code></td><td>%s</td></tr>" % tuple(
            html.escape(str(value)) for value in (item["severity"], item["severity"].upper(), item["rule"], item["path"], item["recommendation"])
        ))
    inventory = "".join("<tr><td>%s</td><td>%s</td><td>%s</td><td><code>%s</code></td></tr>" % tuple(
        html.escape(str(value)) for value in (item["type"], item["name"], item["version"], item["path"])
    ) for item in report["inventory"])
    return """<!doctype html><html lang='lt'><meta charset='utf-8'><meta name='viewport' content='width=device-width'><title>OSecurity ataskaita</title>
<style>body{font:14px system-ui;margin:2rem;color:#20252a}h1{margin-bottom:.2rem}.cards{display:flex;gap:1rem;flex-wrap:wrap}.card{border:1px solid #d8dde3;border-radius:8px;padding:1rem;min-width:120px}.card b{font-size:1.8rem;display:block}table{border-collapse:collapse;width:100%%;margin-top:1rem}th,td{padding:.65rem;border:1px solid #d8dde3;text-align:left;vertical-align:top}.sev{font-weight:700}.critical{color:#a20d1b}.high{color:#bd4a00}.medium{color:#806500}code{overflow-wrap:anywhere}details{margin-top:2rem}</style>
<h1>OSecurity kopijos patikra</h1><p>%s · tik skaitantis skenavimas%s</p><div class='cards'><div class='card'><b>%s</b>Saugumo balas</div><div class='card'><b>%s</b>Kritiniai</div><div class='card'><b>%s</b>Aukšti</div><div class='card'><b>%s</b>Failai</div></div>
<h2>Radiniai</h2><table><thead><tr><th>Rizika</th><th>Taisyklė</th><th>Kelias</th><th>Rekomendacija</th></tr></thead><tbody>%s</tbody></table>
<details><summary>Plėtinių inventorizacija (%s)</summary><table><thead><tr><th>Tipas</th><th>Pavadinimas</th><th>Versija</th><th>Manifestas</th></tr></thead><tbody>%s</tbody></table></details></html>""" % (
        html.escape(report["generatedAt"]), " · DALINĖ ATASKAITA" if report.get("limited") else "", report["score"], report["counts"].get("critical", 0), report["counts"].get("high", 0), report["stats"].get("filesSeen", 0), "".join(rows), len(report["inventory"]), inventory
    )


def main() -> int:
    parser = argparse.ArgumentParser(description="OSecurity read-only Joomla copy scanner")
    parser.add_argument("root", type=Path, help="Joomla public_html copy")
    parser.add_argument("--output-dir", type=Path, default=Path("osecurity-report"))
    parser.add_argument("--baseline", type=Path, help="Previous OSecurity JSON report")
    parser.add_argument("--backup-date", help="Last verified backup date in ISO 8601 format")
    parser.add_argument("--backup-max-age-days", type=int, default=7, help="Alert threshold in days (default: 7)")
    parser.add_argument("--max-files", type=int, default=0, help="Stop after N files for a partial test (0 = unlimited)")
    args = parser.parse_args()
    baseline = json.loads(args.baseline.read_text("utf-8")) if args.baseline else None
    report = Scanner(args.root, baseline, args.backup_date, max(1, args.backup_max_age_days), max(0, args.max_files)).run()
    args.output_dir.mkdir(parents=True, exist_ok=True)
    json_path = args.output_dir / "osecurity-report.json"
    html_path = args.output_dir / "osecurity-report.html"
    json_path.write_text(json.dumps(report, ensure_ascii=False, indent=2), "utf-8")
    html_path.write_text(render_html(report), "utf-8")
    print(json.dumps({"json": str(json_path), "html": str(html_path), "score": report["score"], "counts": report["counts"]}, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())


