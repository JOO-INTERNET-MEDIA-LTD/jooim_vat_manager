#!/usr/bin/env python3
"""Verify the bundled native PrestaShop catalogues against user-facing source strings."""

from collections import Counter
import re
from pathlib import Path
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
DOMAINS = ('Admin', 'Shop')
NS = {'x': 'urn:oasis:names:tc:xliff:document:1.2'}
LOCALES = set("""
bg-BG cs-CZ da-DK de-BE de-DE de-LU el-GR en-CA en-GB en-IE en-US es-ES et-EE
fi-FI fr-BE fr-CA fr-FR fr-LU ga-IE hr-HR hu-HU is-IS it-IT lb-LU lt-LT lv-LV
mt-MT nb-NO nl-BE nl-NL no-NO pl-PL pt-PT ro-RO sk-SK sl-SI sv-SE uk-UA
""".split())
PLACEHOLDER = re.compile(r'%(?:\d+\$)?[sdf]')
PHP_TRANSLATION = re.compile(r"""->trans\(\s*'((?:\\.|[^'\\])*)'\s*,\s*\[\s*\]\s*,\s*'Modules\.Jooimvatmanager\.(Admin|Shop)'""")
SMARTY_TRANSLATION = re.compile(r"""\{l\s+s='([^']+)'\s+d='Modules\.Jooimvatmanager\.(Admin|Shop)'""")


def fail(message):
    raise SystemExit(message)


def source_wordings():
    result = {domain: set() for domain in DOMAINS}
    paths = [ROOT / 'jooim_vat_manager.php', *sorted((ROOT / 'src').rglob('*.php')), *sorted((ROOT / 'views').rglob('*.tpl'))]
    for path in paths:
        text = path.read_text()
        finder = SMARTY_TRANSLATION if path.suffix == '.tpl' else PHP_TRANSLATION
        if re.search(r'->l\(|\{l\b[^}]*\bmod=', text):
            fail(f'{path.relative_to(ROOT)} uses a legacy translation call')
        for source, domain in finder.findall(text):
            result[domain].add(source.replace("\\'", "'"))
    return result


def catalogue(locale, domain):
    name = f'ModulesJooimvatmanager{domain}'
    path = ROOT / 'translations' / locale / f'{name}.{locale}.xlf'
    root = ET.parse(path).getroot()
    file = root.find('x:file', NS)
    if file is None or file.get('target-language') != locale or file.get('original') != name:
        fail(f'Invalid metadata in {path.name}')
    ids = set()
    values = {}
    for unit in file.findall('x:body/x:trans-unit', NS):
        source = unit.findtext('x:source', namespaces=NS)
        target = unit.findtext('x:target', namespaces=NS)
        identifier = unit.get('id')
        if not source or not target or not target.strip() or target.strip() != target:
            fail(f'Empty or untrimmed wording in {path.name}: {source}')
        if source != unit.get('resname') or not identifier or identifier in ids or source in values:
            fail(f'Invalid or repeated translation key in {path.name}: {source}')
        if Counter(PLACEHOLDER.findall(source)) != Counter(PLACEHOLDER.findall(target)):
            fail(f'Formatting placeholders changed in {path.name}: {source}')
        if locale == 'en-US' and source != target:
            fail(f'Canonical English wording changed in {path.name}: {source}')
        ids.add(identifier)
        values[source] = target
    return values


def main():
    actual = {p.name for p in (ROOT / 'translations').iterdir() if p.is_dir()}
    if actual != LOCALES:
        fail(f'Expected locale folders differ: missing={sorted(LOCALES - actual)}, extra={sorted(actual - LOCALES)}')
    expected = source_wordings()
    if not all(expected.values()):
        fail('Both translation domains must have user-facing sources')
    for locale in sorted(LOCALES):
        for domain in DOMAINS:
            entries = catalogue(locale, domain)
            if set(entries) != expected[domain]:
                fail(f'{locale}/{domain}: missing={sorted(expected[domain]-entries.keys())}, extra={sorted(entries.keys()-expected[domain])}')
    print(f'PASS: {len(LOCALES)} locales, {sum(map(len, expected.values()))} domain wordings, intact placeholders')


if __name__ == '__main__':
    main()
