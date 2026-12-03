#!/usr/bin/env python3
"""Build a reproducible local development candidate."""
from hashlib import sha256
from pathlib import Path
import re
import subprocess
import sys
import xml.etree.ElementTree as ET
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

root = Path(__file__).resolve().parents[1]
subprocess.run([sys.executable, root / "tools/check-translations.py"], check=True)
module = "jooim_vat_manager"
entry = root / f"{module}.php"
version = ET.parse(root / "config.xml").getroot().findtext("version")
if version is None or not re.fullmatch(r"[0-9]+\.[0-9]+\.[0-9]+", version):
    raise SystemExit("Invalid version")
if f"$this->version = '{version}';" not in entry.read_text():
    raise SystemExit("Version mismatch")

files = [entry, *(root / name for name in ("config.xml", "index.php", "README.md", "TAX_COVERAGE.md", "LICENSE", "logo.png"))]
files.extend(sorted(root.glob("README.[a-z][a-z].md")))
runtime_types = {"src": {".php"}, "translations": {".php", ".xlf"}, "views": {".css", ".js", ".tpl"}}
for directory, suffixes in runtime_types.items():
    for path in (root / directory).rglob("*"):
        if path.is_symlink():
            raise SystemExit(f"Symlink in runtime: {path.name}")
        if path.is_file() and path.suffix in suffixes:
            files.append(path)

out = root / "dist" / "audit-candidate"
out.mkdir(parents=True, exist_ok=True)
archive = out / f"{module}-v{version}.zip"
with ZipFile(archive, "w", compression=ZIP_DEFLATED) as handle:
    for source in sorted(files):
        if not source.is_file() or source.is_symlink():
            raise SystemExit(f"Invalid source: {source.name}")
        member = ZipInfo(f"{module}/{source.relative_to(root).as_posix()}", date_time=(2026, 1, 1, 0, 0, 0))
        member.external_attr = 0o100644 << 16
        member.compress_type = ZIP_DEFLATED
        handle.writestr(member, source.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)

with ZipFile(archive) as handle:
    if handle.testzip() is not None or len(handle.namelist()) != len(files):
        raise SystemExit("Archive verification failed")

digest = sha256(archive.read_bytes()).hexdigest()
archive.with_suffix(".zip.sha256").write_text(f"{digest}  {archive.name}\n")
print(f"{archive.name} {digest}")
