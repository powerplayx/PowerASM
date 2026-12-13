# PowerASM — working notes for agents

Plain PHP 8 + MariaDB space-management app (see `README.md` for the full feature guide).
No framework, no Composer. The source is tracked in a private GitHub repository
(`PowerASM`, powerplayx@gmail.com).

## Publish after every code change

The live site is a **copy** of this directory, served by Apache at:

- URL: <http://localhost/PowerASM/> (this is the user's localhost document root)
- Path: `/home/deck/Documents/www/powerplayx.com/PowerASM`

Whenever you change a PHP file, stylesheet, script, view, config or asset here, publish
it before you finish the task:

```bash
php scripts/publish.php
```

- `--dry-run` lists changes without writing; `--prune` also deletes files removed here.
- The script preserves the live uploads: `storage/app-branding.json`,
  `storage/branding/`, `storage/customer-logos/`, `storage/floorplans/` and
  `storage/contracts/`. Never copy over those with stale dev copies.
- Publishing writes outside the session workspace and needs `danger-full-access`.
- After copying, the script flushes PHP-FPM's OPcache through a one-shot
  token-protected probe, so a browser refresh shows the new code immediately.
  Use `--no-flush` to skip it, or `--url=…` if the copy is served somewhere else.
- Files are made world-readable after every sync (`chmod -R a+rX`); a file saved with
  mode 600 would otherwise be a 403 for the web server.

Verify with `php scripts/publish.php --dry-run` (must report no changes) and by loading
<http://localhost/PowerASM/> (expect `302` to the sign-in page).

## Versioning and GitHub

- `config/config.php` holds `app.version` — the release version. It is shown in the
  sidebar and busts the CSS/JS cache; always read it, never hard-code it here.
- Every published update gets the next version: `0.5.0 → 0.5.1 … → 0.5.99 → 0.6.0`
  — one patch per update, and every 100 updates the minor goes up by 0.1 (patch 0).

  ```bash
  php scripts/release.php               # bump + publish + commit + tag + push
  # or step by step: version-bump.php, publish.php, commit, tag, push
  ```

- The repository is the **private** GitHub repo `PowerASM` for `powerplayx@gmail.com`.
- Never commit `config/config.php`, `config/000-config.php`, `storage/customer.json`,
  runtime uploads or `*.xlsx`; `.gitignore` covers them. `config/config.example.php`
  is the tracked template.

## Contract printing

- The contract date prints in the format chosen per contract: Thai (`1 ธ.ค. 2569`),
  English (`Dec 1, 2026`) or custom text (`date_style` / `date_custom` columns).
  `App\Models\Contract::formatDate()` is the single formatter; keep the JS preview
  in `assets/js/contract-date.js` in step with it.

## Other conventions

- Database: `local_ASM` on `127.0.0.1`, credentials in `config/config.php`.
- Run `php scripts/db-check.php` to confirm connectivity.
- Lint with `find . -name '*.php' -print0 | xargs -0 -n1 php -l`.
- The end-to-end suite is `tests/smoke.php`; run it against a scratch database because
  the local `local_ASM` passwords are no longer the seeded defaults (see README).
