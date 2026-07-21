# Joomla NewsGrabber (CLI)
Fetches news from https://www.demokratai.lt/naujienos/ and creates/updates Joomla articles in category "Partijos informacija".
- Mode: Full clone + Excerpt
- Images: left as external links (no downloads)
- Author alias: demokratai.lt
- Run every 2 hours via server cron.

## Install
1) Copy `cli/newsgrabber.php` into your Joomla site's **root/cli/** directory (so the final path is `JROOT/cli/newsgrabber.php`). If your site already has a `cli` folder, just put it there.
2) Make sure PHP CLI can run the script: `php -v`.
3) Create (or ensure) the category **"Partijos informacija"** exists (Content → Categories). If not, the script will create it automatically.
4) Create a cron job to run every 2 hours:
   ```bash
   # Linux cron (edit with crontab -e)
   0 */2 * * * /usr/bin/php /home/USER/public_html/cli/newsgrabber.php --source="https://www.demokratai.lt/naujienos/" --mode=both --category="Partijos informacija" --author_alias="demokratai.lt" --images=link --lang="lt-LT" --state=1 --max=15 >> /home/USER/logs/newsgrabber.log 2>&1
   ```

## Usage (manual run)
```bash
php cli/newsgrabber.php --source="https://www.demokratai.lt/naujienos/" --mode=both --category="Partijos informacija" --author_alias="demokratai.lt" --images=link --lang="lt-LT" --state=1 --max=15 --throttle=1.0 --dry=0
```
- `--mode=full|excerpt|both` – what to save into the article (both does fulltext + introtext excerpt)
- `--images=link|local` – leave external links or (future) local downloads (not used now)
- `--state=1|0` – publish state
- `--max` – max items per run
- `--throttle` – seconds to sleep between requests
- `--dry=1` – preview only, without saving

## Notes
- The source site is sometimes returning 502. The script is tolerant and will retry.
- Selectors are tuned for typical WordPress-like markup and can be adjusted in the script if needed.
- Deduplication is done with an internal hash table `#__newsgrabber_items` (created automatically on first run).
- The created articles will include a source attribution link at the end.
