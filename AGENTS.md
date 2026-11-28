# TrackPro GPS – notes for Claude

- Owner is a beginner: explain changes simply (Roman Urdu is fine), one step at a time.
- Laravel 13.11 skeleton + TrackPro code. Server: cPanel shared hosting (no SSH, PHP 8.4, MySQL,
  `exec`/`shell_exec` disabled for PHP, cron + bash available). Database cache store: only cache
  plain values (arrays, strings, numbers) – Laravel 13 does not restore objects from the cache.
- Deploy = push to `main`. `~/trackpro-kit/deploy.sh` (copy of `deploy/deploy.sh`) runs every
  5 min, tests the commit and only then makes it live. Commit `public/build` after `npm run build`.
- Never commit secrets (public repo). Never label simulated GPS data as real.
- Keep company data isolated; add tests for every feature.
