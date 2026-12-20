# irh.lillyrosenthal.org

Lillian Rosenthal's Independent Research in History (IRH) blog: *Policy
Approaches to Reduce Unemployment During the Automation Scare of the 1960s*.

It is a WordPress site with a custom theme. Pushing to `main` on GitHub
deploys it to DreamHost through a git webhook.

## What's in this repository

| Path | What it is |
| --- | --- |
| `wp-content/themes/irh/` | The theme: homepage, blog cards, post pages, Sources page, sign-in, and the write/edit form |
| `wp-config.php` | WordPress configuration. Holds no secrets; it reads them from `config.local.php` |
| `config.local.example.php` | Template for the secrets file (the real one is never committed) |
| `webhook.php` | Receives the GitHub webhook and starts the deploy script |
| `deploy/irh.lillyrosenthal.org.sh` | The deploy script that runs on the server |
| `deploy/local-preview.sh` | Runs the site on your own computer |
| `docs/app_spec.md` | The original spec |

WordPress itself is not in the repository. The deploy script downloads it on
the server the first time it runs.

## Using the site

- **Sign in:** click **Sign in as Lilly** at the very top and enter the password.
- **Post:** click **New post**. Fill in the title, date published, read length
  (leave blank to have it estimated), content, tags and works cited, then
  press the blue **Post** button.
- **Works cited:** add works one at a time. Typing in the box searches every
  work cited in earlier posts; click one to reuse it, or press **Add work** to
  add what you typed as a new work. Put `*asterisks*` around a title to
  italicize it. Web addresses become links.
- **Edit / Remove:** when signed in, every card and post has **Edit** and
  **Remove** buttons. Remove asks "Are you sure?" first. Removed posts sit in
  the WordPress trash for 30 days (`/wp-admin` → Posts → Trash) before they
  are gone for good.
- **Sources page:** built automatically from the works cited of every
  published post, alphabetized, with duplicates merged.
- **Fixing a typo in a citation:** `/wp-admin` → Works Cited → edit the work.
  The fix shows up on every post that cites it.
- **Changing the hero photo:** `/wp-admin` → Appearance → Customize → Header Image.
- **Changing the password:** `/wp-admin` → Users → Profile.

## Previewing on your own computer

```sh
./deploy/local-preview.sh
```

Then open <http://localhost:8047>. The local sign-in password is
`history1960`. Theme edits show up on refresh. The local site has its own
separate posts (stored in `.local/`, which git ignores); delete `.local/` to
start over.

## How deploys work

1. You push to `main` on GitHub.
2. GitHub calls `https://irh.lillyrosenthal.org/webhook.php`, signed with the
   webhook password.
3. `webhook.php` checks the signature against `webhook_password` in
   `config.local.php` and starts `~/deploy/irh.lillyrosenthal.org.sh`.
4. The deploy script:
   - checks out the repository to `~/deploy/irh.lillyrosenthal.org`
   - copies the theme, `wp-config.php` and `webhook.php` into the web root
     (`~/irh.lillyrosenthal.org`)
   - copies `config.local.php` from
     `~/deploy/irh.lillyrosenthal.org.secrets/config.local.php`
   - on the first run only: downloads WordPress, installs it, and creates the
     `lilly` account
   - writes `DEPLOYED` (date, time and git revision) into the web root, visible
     at <https://irh.lillyrosenthal.org/DEPLOYED>

The log is at `~/deploy/deploy.logs/irh.lillyrosenthal.org.deploy.log`. Posts, tags, works cited
and uploaded images live in the database and `wp-content/uploads/` on the
server; deploys never touch them.

## First-time server setup

Do this once. `USER@HOST` below is `lillydebate@vps47444.dreamhostps.com`.

### 1. DreamHost panel

1. **Websites → Manage Websites:** make sure `irh.lillyrosenthal.org` is
   hosted on the VPS under the user `lillydebate`, with web directory
   `/home/lillydebate/irh.lillyrosenthal.org`, and that its free HTTPS
   certificate is on.
2. **MySQL Databases:** create a database (for example `irh_lillyrosenthal`)
   with a new database user and password. Note the hostname it gives you
   (something like `mysql.lillyrosenthal.org`).

### 2. Put the code on GitHub

```sh
cd irh.lillyrosenthal.org
git init -b main
git add -A
git commit -m "Initial site"
git remote add origin git@github.com:FriendlyNeighborhoodHacker/irh.lillyrosenthal.org.git
git push -u origin main
```

(Create the empty repository on GitHub first if it doesn't exist yet.)

### 3. Let the server read the repository

Skip this step if the GitHub repository is public **and** you change the
`REPO` line to the `https://github.com/...` address. Otherwise:

```sh
ssh lillydebate@vps47444.dreamhostps.com
ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519 -N ""      # only if there is no key yet
cat ~/.ssh/id_ed25519.pub
```

Copy the line it prints into GitHub → the repository → **Settings → Deploy
keys → Add deploy key** (read-only is enough). Then, still on the server:

```sh
ssh -T git@github.com     # answer "yes"; it should greet you by repository name
```

### 4. Secrets and the deploy script (on the server)

```sh
mkdir -p ~/deploy/irh.lillyrosenthal.org.secrets
chmod 700 ~/deploy/irh.lillyrosenthal.org.secrets
git clone git@github.com:FriendlyNeighborhoodHacker/irh.lillyrosenthal.org.git ~/deploy/irh.lillyrosenthal.org
cp ~/deploy/irh.lillyrosenthal.org/config.local.example.php ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php
cp ~/deploy/irh.lillyrosenthal.org/deploy/irh.lillyrosenthal.org.sh ~/deploy/irh.lillyrosenthal.org.sh
chmod 600 ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php
chmod +x ~/deploy/irh.lillyrosenthal.org.sh
nano ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php
```

In the editor, replace every `CHANGE-ME`:

- `webhook_password`: a long random string (`openssl rand -hex 24` makes one)
- `db_name`, `db_user`, `db_password`, `db_host`: from step 1
- `salt`: another long random string
- `lilly_password`: the password for the **Sign in as Lilly** button
- `lilly_email`: Lilly's email address (for WordPress password resets)

### 5. First deploy

```sh
~/deploy/irh.lillyrosenthal.org.sh
```

It should end with `=== Deploy finished ... ===`. Open
<https://irh.lillyrosenthal.org> and <https://irh.lillyrosenthal.org/DEPLOYED>.

If the web directory already holds a DreamHost placeholder page
(`index.html` or `favicon.gif`), delete it:
`rm -f ~/irh.lillyrosenthal.org/index.html ~/irh.lillyrosenthal.org/favicon.*`

### 6. Turn on the webhook

GitHub → the repository → **Settings → Webhooks → Add webhook**:

- **Payload URL:** `https://irh.lillyrosenthal.org/webhook.php`
- **Content type:** `application/json`
- **Secret:** the `webhook_password` value from step 4
- **Events:** just the push event

GitHub sends a test "ping" right away; a green check with the response `pong`
means it works. From then on every push to `main` deploys within a few
seconds.

## Troubleshooting

- **Did my push deploy?** Check <https://irh.lillyrosenthal.org/DEPLOYED>, or on
  the server: `tail -30 ~/deploy/deploy.logs/irh.lillyrosenthal.org.deploy.log`.
- **Webhook shows a red X in GitHub:** `403` means the Secret doesn't match
  `webhook_password`; `500` means the deploy script or `config.local.php` is
  missing on the server.
- **Deploy by hand:** run `~/deploy/irh.lillyrosenthal.org.sh` on the server, or
  `curl --data-urlencode "password=THE-WEBHOOK-PASSWORD" https://irh.lillyrosenthal.org/webhook.php`.
- **"Error establishing a database connection":** the `db_*` values in the
  secrets file are wrong. Fix them and run the deploy script again.
- **`/sources/` or a post gives "Not Found" but the homepage works:** the site
  is missing its `.htaccess`. Delete `~/irh.lillyrosenthal.org/.htaccess` if it
  is empty and run the deploy script again.

## Credits

Hero photograph: the March on Washington for Jobs and Freedom, August 28,
1963. Library of Congress, Prints & Photographs Division (digital file
`ds-04000`). `media/hero_image.jpeg` is the web-sized copy made from the
original scan, `media/master-pnp-ds-04000-04000u.tif`.
