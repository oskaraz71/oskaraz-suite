"""Check the new schema is additive, repeatable and included in fresh installs."""
from pathlib import Path
import re, sqlite3, xml.etree.ElementTree as ET
root=Path(__file__).resolve().parents[2]/'packages/component/com_opranesimai'
sql=(root/'admin/sql/updates/mysql/0.3.0.sql').read_text(encoding='utf-8')
assert sql.strip() in (root/'admin/sql/install.mysql.utf8.sql').read_text(encoding='utf-8')
assert ET.parse(root/'opranesimai.xml').findtext('./update/schemas/schemapath')=='sql/updates/mysql'
assert 'DROP ' not in sql and 'ALTER ' not in sql
# SQLite validates the portable CREATE statement; production MySQL engine suffix is omitted.
portable=re.sub(r' ENGINE=InnoDB[^;]*;', ';', sql)
db=sqlite3.connect(':memory:');db.executescript(portable)
db.execute('INSERT INTO "#__opranesimai_trash" VALUES (4, "2026-11-09 00:00:00", 1)');db.executescript(portable)
assert db.execute('SELECT COUNT(*) FROM "#__opranesimai_trash"').fetchone()[0]==1
print('PASS: fresh-install schema, update manifest path and repeatable additive migration preserve rows.')
