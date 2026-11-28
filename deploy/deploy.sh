#!/bin/bash
# =====================================================================
# TrackPro GPS – automatic deploy from GitHub (runs every 5 minutes by cron)
#
#   Repo:  https://github.com/mansoormeraj07/GPS   (branch main)
#   Cron:  */5 * * * *  /bin/bash /home/heptix/trackpro-kit/deploy.sh
#   Log:   ~/trackpro-kit/deploy.log
#
# What it does when there is a NEW commit on main:
#   1. downloads that commit from GitHub into ~/trackpro-kit/release (not the live site)
#   2. runs ALL automatic tests there on an in-memory test database
#      → if any test fails, NOTHING is changed on the live site
#   3. copies the code into ~/trackpro (never touches .env, storage, vendor)
#      and the CSS/JS into the website folder
#   4. runs new database migrations and clears caches
# =====================================================================
set -u
REPO="mansoormeraj07/GPS"
BRANCH="main"
KIT="$(cd "$(dirname "$0")" && pwd)"
HOME_DIR="$(dirname "$KIT")"
APP="$HOME_DIR/trackpro"
DOCROOT="$HOME_DIR/public_html/gps.heptix.ae"
LOG="$KIT/deploy.log"
STATE="$KIT/.deployed-sha"
FAILED="$KIT/.failed-sha"
WORK="$KIT/release"

exec 9>"$KIT/.deploy-running"
flock -n 9 || exit 0

log() { echo "[$(date -u '+%Y-%m-%d %H:%M:%S') UTC] $*" >> "$LOG"; }

# Keep the log small (last 3000 lines)
[ -f "$LOG" ] && [ "$(wc -l < "$LOG")" -gt 4000 ] && tail -n 3000 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"

PHP=""
for p in /opt/cpanel/ea-php84/root/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  if [ -x "$p" ]; then PHP="$p"; break; fi
done
[ -n "$PHP" ] || { log "STOPPED: PHP not found."; exit 1; }

# ---- 1. newest commit on GitHub
SHA="$(curl -fsS --max-time 30 -H 'Accept: application/vnd.github.sha' "https://api.github.com/repos/$REPO/commits/$BRANCH" 2>>"$LOG")"
if ! [[ "$SHA" =~ ^[0-9a-f]{40}$ ]]; then
  log "Could not read the newest commit from GitHub (will try again in 5 minutes)."
  exit 0
fi
[ "$SHA" = "$(cat "$STATE" 2>/dev/null)" ] && exit 0     # already live
[ "$SHA" = "$(cat "$FAILED" 2>/dev/null)" ] && exit 0    # this commit already failed its tests

log "===== New commit ${SHA:0:7} found – deploying ====="
rm -rf "$WORK" && mkdir -p "$WORK"
if ! curl -fsSL --max-time 300 "https://codeload.github.com/$REPO/tar.gz/$SHA" -o "$KIT/release.tar.gz" 2>>"$LOG"; then
  log "STOPPED: download failed (will try again in 5 minutes)."; exit 1
fi
tar -xzf "$KIT/release.tar.gz" -C "$WORK" --strip-components=1 || { log "STOPPED: could not unpack the download."; exit 1; }
rm -f "$KIT/release.tar.gz"

# ---- 2. tests on the downloaded code
# vendor = hard links to the live vendor files: takes no extra disk space, and the class loader
# then loads THIS release's app/ folder (a symlink would load the live app's code instead).
cd "$WORK" || exit 1
cp -al "$APP/vendor" vendor 2>/dev/null || cp -a "$APP/vendor" vendor
cp "$APP/.env" .env
mkdir -p storage/framework/{cache/data,sessions,views,testing} storage/logs storage/app/private bootstrap/cache
# Packages: only the "require" / "require-dev" lists matter (formatting changes are ignored)
COMPOSER_CHANGED=0
"$PHP" -r '$a=json_decode(file_get_contents($argv[1]),true);$b=json_decode(file_get_contents($argv[2]),true);foreach(["require","require-dev"] as $k){$x=$a[$k]??[];$y=$b[$k]??[];ksort($x);ksort($y);if($x!==$y)exit(1);}exit(0);' "$WORK/composer.json" "$APP/composer.json" || COMPOSER_CHANGED=1
if [ "$COMPOSER_CHANGED" = 1 ]; then
  log "composer.json changed: packages will be updated after the tests of the current packages pass."
fi

log "Running all tests on the new code (1-3 minutes)..."
if APP_ENV=testing APP_URL=http://localhost SESSION_SECURE_COOKIE=false DB_CONNECTION=sqlite DB_DATABASE=:memory: CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array \
   "$PHP" -d memory_limit=1024M artisan test > "$KIT/deploy-tests.txt" 2>&1; then
  log "TESTS: ALL PASSED ($(sed 's/\x1b\[[0-9;]*m//g' "$KIT/deploy-tests.txt" | grep -Eo '[0-9]+ passed' | tail -1))"
else
  tail -n 60 "$KIT/deploy-tests.txt" >> "$LOG"
  log "TESTS: SOME FAILED – the live site was NOT changed. Commit ${SHA:0:7} skipped."
  echo "$SHA" > "$FAILED"
  exit 1
fi

# ---- 3. copy code to the live app (never .env, storage, vendor, bootstrap/cache)
copy_dir() {   # copy_dir <name>  – mirrors the folder (files removed in the repo are removed here)
  if command -v rsync >/dev/null 2>&1; then
    rsync -a --delete "$WORK/$1/" "$APP/$1/"
  else
    mkdir -p "$APP/$1" && cp -R "$WORK/$1/." "$APP/$1/"
  fi
}
for d in app config database resources routes tests lang; do
  [ -d "$WORK/$d" ] && copy_dir "$d"
done
cp "$WORK/bootstrap/app.php" "$WORK/bootstrap/providers.php" "$APP/bootstrap/"
for f in artisan phpunit.xml composer.json package.json vite.config.js; do
  [ -f "$WORK/$f" ] && cp "$WORK/$f" "$APP/$f"
done
# public: everything except index.php and .htaccess (the live ones are set up for this server)
if command -v rsync >/dev/null 2>&1; then
  rsync -a --exclude index.php --exclude .htaccess --exclude storage "$WORK/public/" "$APP/public/"
  [ -f "$APP/PUBLIC-FOLDER-IS-A-COPY.txt" ] && rsync -a --exclude index.php --exclude .htaccess --exclude storage "$WORK/public/" "$DOCROOT/"
else
  (cd "$WORK/public" && find . -type f ! -name index.php ! -name .htaccess | while read -r f; do mkdir -p "$APP/public/$(dirname "$f")"; cp "$f" "$APP/public/$f"; done)
  [ -f "$APP/PUBLIC-FOLDER-IS-A-COPY.txt" ] && (cd "$WORK/public" && find . -type f ! -name index.php ! -name .htaccess | while read -r f; do mkdir -p "$DOCROOT/$(dirname "$f")"; cp "$f" "$DOCROOT/$f"; done)
fi
log "Code copied to the live site."

# ---- 4. packages (only when composer.json changed), database, caches
cd "$APP" || exit 1
if [ "$COMPOSER_CHANGED" = 1 ] && [ -f "$KIT/composer.phar" ]; then
  "$PHP" -d memory_limit=1024M -d allow_url_fopen=1 "$KIT/composer.phar" update --no-interaction --no-progress >> "$LOG" 2>&1 \
    && log "Packages updated." || log "WARNING: composer update failed (see above)."
fi
"$PHP" artisan migrate --force >> "$LOG" 2>&1 || log "WARNING: database migration failed (see above)."
"$PHP" artisan optimize:clear >> "$LOG" 2>&1
"$PHP" artisan view:cache >> "$LOG" 2>&1

echo "$SHA" > "$STATE"
rm -f "$FAILED"
log "===== DONE: commit ${SHA:0:7} is live. ====="

# The deploy script updates itself from the repo for the next run. mv (not cp) gives the file a
# new inode, so this running copy is not changed under bash's feet.
if [ -f "$WORK/deploy/deploy.sh" ]; then
  cp "$WORK/deploy/deploy.sh" "$KIT/deploy.sh.new" && mv -f "$KIT/deploy.sh.new" "$KIT/deploy.sh"
fi
rm -rf "$WORK"
exit 0
