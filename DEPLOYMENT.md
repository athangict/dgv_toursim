# Deployment guide (dgv_tourism)

Deployment files only. No PHP application code was changed. (The repository
name is spelled `dgv_toursim`; the app and database are `dgv_tourism`.)

## Local
- Start: `docker compose up -d --build`, then open http://localhost:8083/
- Uses its own local database (`dgv_tourism`, imported from
  `data/updated_db.sql` on first start only). Do not use the root
  `DATABASE.sql`: it is an older database (`monal_hab`, 149 tables).
- SendGrid is blocked. SSO and other outside calls are **not** blocked: do not
  use real CID numbers.
- Local SSO needs port 80: see `docker-compose.yml`.
- `docker compose down -v` deletes the local database.

## Dokploy development
1. Compose service, branch `develop`, path `./docker-compose.dev.yml`.
   Keep Autodeploy off until the first deployment has been checked.
2. Use the shared database server's **internal** host, port 3306, with
   tourism's own database and user. Never use root, `dheyma` or another app's
   user:
   ```sql
   CREATE DATABASE dgv_tourism CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   CREATE USER 'dgv_tourism_app'@'%' IDENTIFIED BY '<new password>';
   GRANT ALL PRIVILEGES ON `dgv\_tourism`.* TO 'dgv_tourism_app'@'%';
   ```
3. Import `data/updated_db.sql` into an **empty** database only. The dump has
   `DROP TABLE` statements, so importing again deletes live data. Expect 180
   tables and 17 users. Then empty the imported `session` table (old logins).
4. Set the environment values in Dokploy, with "Create Environment File" on.
   `DB_PASS` and `INITIAL_DEFAULT_PASSWORD` are required and must be
   **different**. Never reuse passwords between apps.
5. Set `LEGACY_STATIC_SALT=MONAL-ERP@APL_BTN`. `APP_NAME` changed from MONAL
   to TOURISM and is part of the password salt, so imported passwords may need
   the old salt (not tested with a real login). Do not change `APP_NAME`, `ERP_TAG` or
   `APL_CLIENT` again: existing passwords would stop working.
6. SSO needs its own **Development** client. Its redirect address must be
   exactly `https://<domain>/auth/callback`. Put that client's ID and secret
   in Dokploy, not the Local client's.
7. Domain: service `app`, port 80, HTTPS. See the first known risk before
   adding it. Check the page content, not only HTTP 200.
8. Back up the database and the three upload volumes. The volumes start empty:
   the 10 files under `data/uploads` in git are not in the image.

Production uses `docker-compose.prod.yml`. It does **not** block email, and it
needs a default password of 12+ characters with upper and lower case letters,
a number and a symbol.

## Known risks (for the developers)
- **Pages run without a login.** `init()` (for example in
  `TouristController.php`) calls `redirect()` but does not stop, so the action
  still runs. Logged-out requests to `/tour` and `/application/panel1` got a
  302 with the page in its body. POST actions were not tested but may run too.
  Fix this in one shared place, and restrict who can reach the site until then.
- `FlashMessage.php` prints messages into JavaScript unescaped. This hides SSO
  errors (`missing ) after argument list`) and is an XSS risk.
- The SSO link requests only `openid`, so SSO may not send an email. None of
  the 17 users has a `uuid`, so SSO account matching may fail.
- The SendGrid login is hard-coded in `EmailPlugin.php`. Replace it and move
  it out of the code. `global.php` also has a hard-coded default password.
- `.env`, the SQL files and 10 uploaded documents are in git **temporarily**
  and stay in its history. Replace the exposed secrets before production.
- Any password login attempt resets an account to the default password if
  `logins = 0` and it has a salt (1 account in the imported data).
- `/auth/forgotpwd` returns 500: the `appsetting` view helper is missing.
- PHP syntax errors (Accounts, party-adjustment):
  `editpartyadjustment.phtml:153` and `getsalesmemo.phtml:42`.
- `updated_db.sql` has no triggers, procedures or functions. Ask the client
  whether the live database has any.
- `main`'s `.env` has a `/* */` comment that Docker Compose cannot read.
  On `develop` it starts with `#`. Keep that when merging from `main`.
- `composer.lock` is agri's: both apps require the same packages.
