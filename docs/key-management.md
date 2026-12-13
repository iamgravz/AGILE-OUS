# Key management

AGILE-OUS has four long-lived secrets: the encryption key, the database password, the email password and the deploy key. This page says what each one protects, where it is kept, who holds it, how to change it, and what to do if one leaks.

Never put a secret in git, a chat, an email, a screenshot or a document other than the password manager. `.env` is git-ignored for this reason.

## The secrets

| Secret | Protects | Kept in | Can be changed |
|---|---|---|---|
| `ENCRYPTION_KEY` | Welfare cases, notes, referrals, follow-ups, resolutions, attachments and guest details (AES-256-GCM, see [database.md](database.md)); also keys the hashes of six-digit codes | `.env` on the server | Not yet: see [Not done yet](#not-done-yet) |
| `DB_PASS` | The MySQL database | `.env` on the server; hPanel → Databases | Yes, any time |
| `SMTP_PASS` | Sending email: a Google app password for the organization's Gmail account | `.env` on the server; Google account → Security → App passwords | Yes, any time |
| Deploy key (`github-actions-deploy`) | GitHub Actions signing in to the server to deploy | Private half: GitHub → Settings → Secrets → `DEPLOY_SSH_KEY`. Public half: `~/.ssh/authorized_keys` on the server | Yes, any time |
| Owner's SSH key | The system owner signing in to the server | The owner's computer; public half in `~/.ssh/authorized_keys` | Yes, any time |
| `APP_KEY` | Nothing. It is in `.env.example` because the project brief lists it; no code reads it | `.env` | Not needed |

The other deploy settings in GitHub Secrets (`DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_USER`) are not secret; they are kept there to stay out of the public workflow file. The server's public host keys are pinned in `.github/workflows/ci-cd.yml`.

## Short-lived tokens

These are made by the system and never need handling by a person. Each is random (`random_bytes`), stored only as a SHA-256 hash, and expires.

| Token | Lifetime |
|---|---|
| Session ID | Ends after `SESSION_IDLE_MINUTES` without activity (30 by default), on logout, or when the password changes; a new ID at every login |
| CSRF token | One per session; compared with `hash_equals` |
| 6-digit sign-in code | 10 minutes, one use |
| Trusted-device cookie | Until its `expires_at`; removed when the password changes |
| Password reset, application access and registration links | Until `expires_at`, one use |

## Generating

- `ENCRYPTION_KEY`: `php jobs/generate_key.php`, which prints 32 random bytes in base64. `EncryptionService` refuses any key that is not exactly 32 bytes.
- Deploy key: `ssh-keygen -t ed25519 -C github-actions-deploy -f deploy_key -N ""`, made for deployment only and used nowhere else.
- `DB_PASS`: hPanel's password generator, at least 16 characters.
- `SMTP_PASS`: Google makes the app password; it cannot be chosen.

## Storing

- On the server, `.env` is in `~/agile`, outside the web root, with permission `600` (only the account owner can read it). A browser request for `/.env` gets 403.
- `jobs/preflight.php` checks on every deployment that `ENCRYPTION_KEY` is set; the deployment's `rsync` never overwrites `.env`.
- The encryption key is used in three separate ways: directly for AES-256-GCM, with a new random IV for every value; through HMAC as a derived key for the guest email blind index; and through HMAC as another derived key for the six-digit sign-in and email codes. A leaked database alone cannot be decrypted, matched against a list of emails, or used to work out a code waiting to be used.

## Who holds them

| Secret | Holder | Backup copy |
|---|---|---|
| `ENCRYPTION_KEY` | System owner | Password manager entry "AGILE-OUS ENCRYPTION_KEY", and a printed copy in a sealed envelope kept by the MSW Committee Head |
| `DB_PASS`, `SMTP_PASS` | System owner | Password manager; both can be reset, so no printed copy |
| Deploy key | GitHub only | None needed: make a new one if it is lost |

When the system owner changes (for example, a new term), hand over the password manager entries in person, then change `DB_PASS`, `SMTP_PASS` and the deploy key. `ENCRYPTION_KEY` is handed over, not changed.

## Backing up the encryption key

Database backups do not contain `ENCRYPTION_KEY` ([restore.md](restore.md)). Without the same key, every encrypted welfare record and attachment is lost for good.

1. After setting up the server, copy the `ENCRYPTION_KEY` line from `.env` into the password manager.
2. Print it once, seal it in an envelope marked "AGILE-OUS ENCRYPTION_KEY, do not open unless restoring", and give it to the MSW Committee Head.
3. Once a semester, restore the latest backup into a test database with the saved key and open one welfare case. If it reads, the copy is good.

## Changing a secret

### DB_PASS

1. hPanel → Databases → the AGILE database user → Change password.
2. On the server, put the new password in `DB_PASS` in `~/agile/.env`.
3. Open the site. If it shows a database error, the two passwords differ.

### SMTP_PASS

1. Google account of the organization's Gmail → Security → App passwords → make a new one named "AGILE-OUS".
2. Put it in `SMTP_PASS` in `~/agile/.env`.
3. Send a test email from the system (for example, a password reset to your own account).
4. Delete the old app password in Google.

### Deploy key

1. Make a new key pair (see [Generating](#generating)).
2. Back up `~/.ssh/authorized_keys` on the server, then add the new public key.
3. GitHub → Settings → Secrets and variables → Actions → `DEPLOY_SSH_KEY` → Update, and paste the whole private key file.
4. Re-run the last deployment in GitHub Actions. When it is green, remove the old public key from `authorized_keys`.
5. Delete the private key file from your computer.

## If a secret leaks

| Leaked | Do this at once |
|---|---|
| `DB_PASS` | Change it ([above](#db_pass)). Check `audit_logs` and hPanel's database access logs for activity you do not recognize. |
| `SMTP_PASS` | Delete the app password in Google, make a new one. Check the Gmail Sent folder for emails the system did not send. |
| Deploy key | Remove its line from `~/.ssh/authorized_keys`. Deployments stop until a new key is set up ([above](#deploy-key)). Check `~/agile-deploys.log` for deployments you did not make. |
| `ENCRYPTION_KEY` alone | Not enough to read anything without a copy of the database. Change `DB_PASS` and the hosting password, so the database stays out of reach. |
| `ENCRYPTION_KEY` and a database copy | The welfare data in that copy can be read. Tell the MSW Committee Head, who decides on notifying the affected students under the Data Privacy Act (within 72 hours of knowing, for the National Privacy Commission). |
| The whole `.env` | All of the above. |

Record each incident in `docs/development-log.md`: what leaked, when it was found, and what was changed.

## Not done yet

- **Changing `ENCRYPTION_KEY`.** Encrypted values carry no key version, so a new key cannot read old data. Changing it needs a script that decrypts every encrypted column and attachment with the old key and encrypts them again with the new one, with the site offline. Until then, the key is kept, not changed, and its backup above is what keeps the data safe.
- **`APP_KEY`.** Unused. Leave it empty.
