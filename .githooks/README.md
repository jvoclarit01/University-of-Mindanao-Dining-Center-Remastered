# UMDC git hooks

These hooks enforce parts of UMDC-ISP-2026-02 §4.11.3 (Secrets and Source Control).

## Activate (once per clone)

```bash
git config core.hooksPath .githooks
```

On Windows, run the same command from Git Bash or PowerShell — Git for Windows ships
with the bash interpreter the hook uses.

## What the hook does

- Blocks staged files named `users.sql`, `fix_db.php`, `build_output.txt`,
  `migrate_output.txt`, `.env`, `.env.production`, `.env.backup`, `auth.json`.
- Scans staged content for bcrypt hashes, PEM private keys, AWS access keys, and
  hardcoded credential assignments.
- Skips the audit / policy / plan / progress-report markdown files in `Documents/`
  (they intentionally reference the patterns by name).

## Bypassing

`git commit --no-verify` skips the hook. Per UMDC-ISP-2026-02 §4.14.1, every bypass
is a logged security event and requires written ISO justification in the commit
message.
