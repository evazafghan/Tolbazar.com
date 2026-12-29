# TolBazar on a local Linux server

A trial installation on a computer on your own network, before the Namecheap VPS (`NAMECHEAP_DEPLOYMENT.md`).
It runs the **same containers, proxy and deploy script** as the VPS, so what works here works there.

**It is not production.** SMS is not sent (sign-in codes go to the log), backups stay on the server, and the demo
data has publicly known passwords. Use it on a private network only, never open it to the internet.

## What you need

- A 64-bit Linux server (Ubuntu or Debian recommended), **4 GB memory** or more,
  **10 GB free disk** or more, and a fixed address on your network (set a DHCP reservation in your router).
- Docker Engine with the Compose plugin: <https://docs.docker.com/engine/install/>, then
  `sudo systemctl enable --now docker`.
- `git` and `openssl` (`sudo apt install git openssl`).
- Ports 80 and 443 free on the server (no other web server running).
- To download the ready-made images: a GitHub token with the **read:packages** permission
  (GitHub → Settings → Developer settings → Personal access tokens). Without one, use `--build` (below).

## Install

```bash
git clone https://github.com/evazafghan/Tolbazar.com.git tolbazar   # git 2.42 or newer (SHA-256 repository)
cd tolbazar
git checkout main
echo <token> | sudo docker login ghcr.io -u <your GitHub user> --password-stdin
sudo infra/scripts/local-server.sh install
```

If `infra/scripts/local-server.sh` is not there, the pull request that adds it is not merged into `main` yet:
merge it and wait for the `images` workflow on `main` to finish (it builds and publishes the images), or try the
branch now with `git checkout <branch>` and `install --build`.

It takes about 5 minutes and stops at the first problem with a message saying what to do. It:

1. writes the settings with new random passwords to `/etc/tolbazar` (readable by root only; never in git);
2. makes a local certificate authority and an HTTPS certificate for the four names;
3. downloads the images CI built and tested for this commit of `main`;
4. backs up the database (from the second run on), runs the migrations, starts everything and checks it is healthy
   (`infra/scripts/deploy.sh`, the same as on the VPS);
5. starts the proxy on ports 80 and 443 and loads the demo data (DEMO stores, products, vendor accounts).

It ends by printing what to do on each device, and the website login. `sudo infra/tests/local-server-smoke.sh` then
checks the install the way a device would (CI runs the same install and checks on every change).

Options:

| Option | Meaning |
|---|---|
| `--domain shop.lan` | other names than `tolbazar.lan` (first install only) |
| `--build` | build the images on the server from this checkout instead of downloading them (no token; 15–30 min). Use it to try a branch that is not on `main` yet |
| `--tag <commit>` | a particular commit of `main` |
| `--no-demo` | start empty |

## Open it from your devices

1. **Names.** Point `tolbazar.lan`, `api.tolbazar.lan`, `vendor.tolbazar.lan` and `admin.tolbazar.lan` at the
   server: either in your router's DNS settings, or in each device's hosts file
   (Linux/macOS `/etc/hosts`, Windows `C:\Windows\System32\drivers\etc\hosts`, as administrator):
   ```
   192.168.1.50  tolbazar.lan api.tolbazar.lan vendor.tolbazar.lan admin.tolbazar.lan
   ```
   (the install prints the line with your server's address). Phones cannot edit their hosts file: use the router.
2. **Trust the certificate.** Copy `/etc/tolbazar/local-ca/local-ca.crt` from the server and install it once:
   - Windows: double-click → Install certificate → Local machine → "Trusted Root Certification Authorities".
   - macOS: open it in Keychain Access → System → double-click it → Trust → Always trust.
   - Ubuntu: `sudo cp local-ca.crt /usr/local/share/ca-certificates/tolbazar-local.crt && sudo update-ca-certificates`.
     Firefox keeps its own list: Settings → Certificates → Import.
   - Android: Settings → Security → Encryption & credentials → Install a certificate → CA certificate.
   - iPhone: open the file, install the profile, then Settings → General → About → Certificate Trust Settings → on.

   Only this server's certificate authority is trusted; its private key never leaves `/etc/tolbazar/local-ca`.
3. **Open** <https://tolbazar.lan> (customers), <https://vendor.tolbazar.lan>, <https://admin.tolbazar.lan>.
   Every website first asks for the login printed at the end of the install (also in
   `/etc/tolbazar/local-server-login.txt`), so nobody else on the network wanders in.

## Signing in

- **Codes.** Nothing is sent by SMS. After asking for a code on a sign-in page, read it on the server:
  `sudo infra/scripts/local-server.sh code 0799000001`
- **Customers:** any phone number (07…) creates a new customer.
- **Vendors (demo data):** owners `0799000001` and `0799000002`, password `demo-vendor-password`, then a code;
  staff `0799008001` with a code only.
- **Admin:** create your account: `sudo infra/scripts/local-server.sh admin 07XXXXXXXX`. It prints a password and a
  two-factor setup link **once**; add the link to an authenticator app (Google Authenticator, Aegis, …).

## Phone apps (customer and driver)

The apps need this server's API address and its staging key built in, so you build them yourself, on a computer
with Flutter and the Android SDK (`mobile/README.md`). The server prints the exact commands:

```bash
sudo infra/scripts/local-server.sh apps
```

Then install the APK (`build/app/outputs/flutter-apk/app-debug.apk`) on the phone. The phone also needs the names
from your router's DNS and the certificate authority installed (above). Only **debug** builds trust a certificate
authority the user installed; store builds never do. The key is inside the app, so give these builds only to people
who may use this server.

Product photos load without the website login (they are public on the real site too); every page still asks for it.

## Day to day

| Task | Command |
|---|---|
| Update to the latest `main` | `git pull && sudo infra/scripts/local-server.sh update` |
| Try your own changes | `sudo infra/scripts/local-server.sh update --build` |
| Go back to the previous version | `sudo ENV_FILE=/etc/tolbazar/staging.env infra/scripts/deploy.sh staging --rollback` |
| What is running | `sudo infra/scripts/local-server.sh status` |
| Check it works (HTTPS, logins, API, sign-in codes) | `sudo infra/tests/local-server-smoke.sh` |
| Stop / start | `sudo infra/scripts/local-server.sh stop` / `start`. After a reboot it starts by itself, unless you stopped it |
| Logs | `sudo ENV_FILE=/etc/tolbazar/staging.env infra/scripts/stack.sh staging logs -f --tail 100 php queue` |

Backups: before every deploy a database dump goes to `/var/backups/tolbazar` (the last five are kept). They are on the
same disk, so they protect against a bad update, not against a broken server. The VPS uses encrypted off-site
backups instead (BACKUP_RECOVERY.md).

To check a backup without touching the running database, restore it into a scratch copy:
```bash
st() { sudo ENV_FILE=/etc/tolbazar/staging.env infra/scripts/stack.sh staging "$@"; }
st exec -T postgres sh -c 'createdb -U "$POSTGRES_USER" restore_check'
sudo cat /var/backups/tolbazar/<file>.dump | st exec -T postgres sh -c 'pg_restore -U "$POSTGRES_USER" -d restore_check --no-owner --no-privileges'
st exec -T postgres sh -c 'psql -U "$POSTGRES_USER" -d restore_check -c "select count(*) from stores"; dropdb -U "$POSTGRES_USER" restore_check'
```

## Remove it

```bash
sudo infra/scripts/local-server.sh stop
sudo ENV_FILE=/etc/tolbazar/staging.env infra/scripts/stack.sh staging down -v   # deletes the database and photos
sudo ENV_FILE=/etc/tolbazar/edge.env infra/scripts/edge.sh down -v
sudo rm -r /etc/tolbazar /var/backups/tolbazar
```
Then remove the certificate authority from your devices.

## Moving to the VPS later

The VPS follows `NAMECHEAP_DEPLOYMENT.md`; nothing from this server is copied over (new passwords, no demo data, real
SMS, Let's Encrypt certificates, off-site backups). The local server can stay as your staging copy.
