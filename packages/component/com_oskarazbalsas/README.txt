oBalsas lifecycle DB fix

Files:
- script.php -> component root
- admin/sql/updates/mysql/0.6.7.sql -> same component path

Cause:
The old 0.4.0 update used CREATE TABLE IF NOT EXISTS. On an existing table this
never adds missing started_at / paused_at / finished_at columns. Joomla could
therefore record the update version while the columns remained absent.

The installer script now checks each lifecycle column and adds only missing
ones during install/update. The SQL update provides the normal schema migration.
