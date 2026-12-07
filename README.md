# Portfolio CMS — Setup Guide :: 

Your portfolio is now a dynamic PHP + MySQL site with a full admin
panel at `/admin` for managing every section: certifications
(including multi-course bundles), education, service record /
experience letters, the Special Achievement slider, key highlights,
Latest Posts, hero stats, admin accounts with roles, and site-wide
settings (hero text, contact info, CV and Service Record PDFs) — plus
a Dashboard with visitor/download analytics, a broken-file checker,
and an activity log.

> **Reinstalling from a clean server/database?** This is the simple
> path — follow steps 1–6 below in order. `schema.sql` already
> contains every table this version needs, so you do **not** need
> anything from the `migrations/` folder (that's only for upgrading
> an *existing* install without losing data — see "Upgrading an
> existing install" further down, which doesn't apply to a fresh
> start).

The public homepage shows 9 certifications per page with pagination
controls for the rest — clicking a certificate still opens the same
document viewer / course-list popup as before, regardless of which
page it's on.

## What you need on your hosting

- PHP 8.0+ with the PDO MySQL extension (standard on almost all
  shared hosting — cPanel, Hostinger, etc.)
- A MySQL or MariaDB database
- Ability to upload files via FTP/SFTP or a file manager

## 1. Copy your existing assets

This project references your already-uploaded certificate/education/
experience scans under `assets/...` — the exact same paths your old
static `index.html` used. **Copy your existing `assets/` folder into
the root of this project**, alongside `index.php`, so those paths
keep resolving. Anything you add later through the admin panel is
stored separately under `uploads/`, so the two folders coexist fine.

## 2. Create the database

In your hosting control panel (or via CLI), create an empty MySQL
database and a database user with full privileges on it. Then import
the schema:

```
mysql -u your_db_user -p your_db_name < schema.sql
```

(Most shared hosts also let you do this by pasting `schema.sql`'s
contents into phpMyAdmin's "Import" or "SQL" tab.)

## 3. Configure the app

Copy `config.sample.php` to `config.php` and fill in:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
...
define('APP_SECRET', 'a-long-random-string-you-make-up');
```

`config.php` is never committed/shared — it holds your real
credentials.

## 4. Make `uploads/` writable

Your hosting's PHP process needs write access to the `uploads/`
folder (and its subfolders) so the admin panel can save new
images/PDFs. On most shared hosting, `chmod 755 uploads` (or `775`)
is enough; ask your host if uploads fail with a permissions error.

## 5. Load your existing content

**Already deployed this before this update?** Skip to "Upgrading an
existing install" below instead — don't re-run `seed.php`.

**Fresh install:** visit `https://yourdomain.com/seed.php` once in
your browser (or run `php seed.php` via SSH). This loads everything
you currently have — all certifications, education entries,
experience letters, the Special Achievement slides, key highlights,
and hero stats — into the database, and creates your first admin
login as a **super admin**:

```
username: admin
password: ChangeThisPassword123!
```

**Immediately after seeding:**
1. Go to `/admin`, log in with that account, then go to **Manage
   Admins → Edit** and set a new password (this is now a real screen —
   see "Admin roles & Manage Admins" below).
2. Delete or rename `seed.php` so it can't be run again / found by
   anyone else. It refuses to run a second time regardless, but it's
   good hygiene to remove it from a live site.

## Upgrading an existing install

If you deployed this CMS before admin roles / Service Record download
tracking existed, your database is missing a few things `seed.php`
won't fix (it refuses to run once you have data). Instead, run the
migration once:

```
mysql -u your_db_user -p your_db_name < migrations/002_admin_roles_and_service_record_downloads.sql
```

(or paste its contents into phpMyAdmin's SQL tab). This adds the
`role` column to admin accounts, **automatically promotes your
existing admin account to super admin**, and widens the downloads
table so Service Record downloads can be logged.

If you already had that and are now updating to the enhanced
Dashboard (activity log, last-login tracking), run one more:

```
mysql -u your_db_user -p your_db_name < migrations/003_activity_log_and_last_login.sql
```

Then just copy the rest of this update's files over your existing
ones (`index.php`, `download.php`, everything under `admin/` and
`includes/`, and the `migrations/` folder) — your data stays exactly
as it is.

## 6. You're live

- Public site: `https://yourdomain.com/`
- Admin panel: `https://yourdomain.com/admin/`

Every change you make in the admin panel — adding a certification,
uploading a new experience letter, editing the hero text, swapping
the CV PDF — appears on the live site immediately. There's no
separate "publish" step.

## How the pieces fit together

| Folder/file | Purpose |
|---|---|
| `index.php` | The public site. Pulls everything from the database — same visual design as before. |
| `config.php` | Your DB credentials (create from `config.sample.php`). |
| `schema.sql` | Database structure — import once (fresh installs). |
| `migrations/` | SQL patches for upgrading an existing install without losing data. |
| `seed.php` | One-time loader for your existing content — run once, then remove. |
| `download.php` | Public download router — logs CV/certificate/service-record downloads, then serves the file. |
| `admin/export.php` | CSV export for the Dashboard's analytics tables. |
| `posts_cron.php` | Optional — scheduled RSS refresh for Latest Posts (see below). |
| `includes/` | Shared backend code (DB connection, auth, uploads, data access, analytics, RSS fetch). |
| `admin/` | The admin panel. |
| `uploads/` | Files uploaded through the admin panel land here. |
| `assets/` | Your existing scans/certificates — copy this over from the old static site. |

## Admin panel sections

- **Dashboard** — visitor analytics, CV/Certificate/Service Record
  download analytics, per-item breakdown tables, trend indicators,
  most-downloaded spotlights, a broken-file checker, browser/device
  breakdown, storage size, RSS feed status, and a recent-activity feed.
  See "Visitor & download analytics" and "Dashboard health & operations
  tools" below for the full picture.
- **Certifications** — add/edit/delete certificates. Tick "This is a
  multi-course bundle" to attach a course list (like the Coursera
  specializations) — each course gets its own image/PDF and opens
  individually, exactly like the current site.
- **Education** — academic credentials with scanned certificates.
- **Service Record** — the experience-letter register (title, org,
  period, active/closed status, bullet highlights, scanned letter).
- **Special Achievements** — the homepage slider. Add as many slides
  as you like; navigation arrows and dots adjust automatically. Each
  slide's primary button can either link somewhere (e.g. `#achievements`)
  or open the document viewer using an uploaded certificate image/PDF
  (like the AI Daksh Badge does).
- **Key Highlights** — the numbered achievements list.
- **Latest Posts** — the "Latest Updates" section on the homepage. See below.
- **Hero Stats** — the stat tiles under the hero (e.g. "11+ RFPs
  managed").
- **Site Settings** — hero text, contact details, letterhead bar, LinkedIn
  profile URL, and the CV / Service Record PDF files.
- **Manage Admins** — super admins only (see "Admin roles" below).

Every delete action, and every save that involves uploading a file,
shows a confirmation popup first ("Delete this certification and its
files? This cannot be undone." / "Save this certification? Any files
you selected will be uploaded now.") — including removing a course
from inside a bundle or a line from Key Highlights/Hero Stats, which
happen inside a larger form rather than their own delete button.

## Visitor & download analytics

Every homepage view is logged (`page_visits` table), and every CV,
certificate, or service-record download made through the site's own
buttons is logged (`downloads` table). The Dashboard now shows, for
each of the four (Visitors, CV, Certificates, Service Records):

- **Total** (all-time)
- **Last 3 months**, broken down month by month
- **Last 3 years**, broken down year by year
- A **▲/▼ trend badge** — this month vs. last month, at a glance
- A **⬇ CSV** export link, so you can chart this elsewhere or keep an
  offline record

Plus, since certificates and service-record entries are now tracked
individually:
- A **per-item breakdown table** — which specific certificate (or
  which specific experience letter) was downloaded, how many times,
  and when it was last downloaded — **paginated 5 at a time**, with
  Prev/Next controls, so a long list of certifications stays readable.
- A **"Most Downloaded" spotlight** — your single most-downloaded
  certificate and most-downloaded service-record entry, called out on
  their own.

Two things worth knowing:
- Only downloads made through the site's own "Download PDF" / "Download
  my CV" buttons are counted — someone linking directly to a PDF file
  bypasses the counter. This is intentional (no extra step needed on
  your end) and standard for this kind of lightweight, dependency-free
  tracking.
- There's no bot/crawler filtering. For a personal portfolio this is
  usually fine, but treat the numbers as "hits", not "verified unique
  humans," if that distinction matters to you.

## Dashboard health & operations tools

Beyond raw analytics, the Dashboard also gives you:

- **File Check** — scans every certificate, education, service-record,
  and achievement file path stored in the database and flags any that
  don't actually exist on disk (e.g. a forgotten upload, or files
  moved without updating the record). Shows a clean green checkmark
  when everything's fine.
- **Browser / Device Breakdown** — a rough "Chrome 62%, Safari 21%, ..."
  split, built from the browser info already collected on each visit.
  Simple substring matching, not a replacement for real analytics —
  good enough for a general sense of who's visiting.
- **Storage & Feed Status** — total size of your `/uploads` folder (so
  you notice before a host's storage quota becomes a problem), plus
  the Latest Posts RSS feed's last fetch time, result, and whether it
  succeeded.
- **Recent Activity** — the last 10 create/update/delete actions across
  the whole panel, with who did it and when. Useful the moment more
  than one admin has access.

## LinkedIn profile & Latest Posts

Add your LinkedIn profile URL under **Site Settings** — it appears next
to your contact details and as a "Follow along on LinkedIn" link above
the Latest Updates section.

**On "automatically fetch" your latest LinkedIn posts** — being upfront
about a real constraint: LinkedIn does not offer a public API or RSS
feed for a personal profile's own posts to third-party sites like this
one. There's no way to build genuine automatic fetching against
LinkedIn directly without going through LinkedIn's official Partner
Program (a business approval process, not something any personal site
can just plug into). So this build gives you two honest options instead,
both managed from the **Latest Posts** admin page:

1. **Manual entries (recommended, most reliable)** — add a title,
   short snippet, and link to the post yourself when you publish one.
   Takes 30 seconds, always works, and you can optionally paste
   LinkedIn's own **"Embed this post"** code (right-click any public
   LinkedIn post → *Embed this post*) to show a real, live LinkedIn
   embed instead of a plain card.
2. **RSS/Atom auto-fetch, if you have a feed URL** — if you already
   run a blog that also gets your updates, or you set up a third-party
   bridging tool that mirrors your LinkedIn activity as an RSS/Atom
   feed, paste that feed's URL under Site Settings → Latest Posts, then
   click "Fetch from RSS feed" on the Latest Posts page to pull in new
   items (matched by URL, so re-fetching never duplicates). This isn't
   scheduled automatically out of the box — click the button whenever
   you want to refresh, or ask your host to run
   `php /path/to/posts_cron.php` on a schedule if you'd like it hands-off
   (see `posts_cron.php`). That file is blocked from direct web access
   by `.htaccess`, but cron invokes it via the PHP CLI, which still works fine.

## Admin roles & Manage Admins

There are two roles:

- **Super admin** — full access. Can create, view, update, *and
  delete* anything (certifications, education, service record,
  achievements, posts, key highlights, hero stats), and can create,
  edit, and delete other admin accounts under **Manage Admins**
  (visible in the sidebar only to super admins).
- **Admin** — can create, view, and update everything, but **cannot
  delete anything**. Delete buttons are hidden from their view
  entirely, and the same restriction is enforced on the server side
  too (not just hidden in the UI) — so even a modified request can't
  bypass it. This also covers "remove a line" actions on the Key
  Highlights and Hero Stats pages (which work by rewriting the whole
  list) and removing a course from inside a certification bundle —
  regular admins can add and edit those, just not remove entries.
  They also don't see the "Manage Admins" page at all.

**Managing admin accounts:** log in as a super admin → **Manage
Admins** → **+ Add Admin** to create a new one (choose their role
there), or **Edit** an existing one to change their username, role, or
reset their password (leave the password field blank to keep the
current one). A super admin can't delete their own account while
logged in as it, and the system won't let you delete or demote the
*last* remaining super admin — so you can never accidentally lock
yourself out of admin management entirely.

To change your own password: **Manage Admins → Edit** next to your own
account (works the same way for any account).

**Manage Admins** also shows each account's last login time (or
"Never" if it hasn't been used yet) — handy for spotting dormant
accounts — and the **Recent Activity** feed on the Dashboard logs
every create/update/delete action, by whom and when, across the
whole panel.

## Security notes

- Change the seeded admin password immediately (Manage Admins → Edit).
- Keep `config.php` out of version control / public access (it
  already sits outside any web-servable "static" assumption since PHP
  files execute rather than serve as text, but never rename it to
  `.txt` or similar).
- `uploads/` accepts images and PDFs only, with extension allow-lists
  enforced server-side — don't loosen these without adding real
  content-type/malware scanning.
- All admin forms are CSRF-protected and require login.
- Give the "Admin" (non-super) role to anyone who needs to keep the
  site updated day-to-day without being able to delete content or
  manage other logins — reserve "Super admin" for yourself and anyone
  you fully trust with the whole site.

---

## Latest admin-panel changes (read this if upgrading)

- **Top bar:** "Welcome back, {Name} ({Role})", plus a profile dropdown (avatar, top-right) with My Profile, Settings, Help, Log out.
- **Sidebar:** icon + label for every item; collapsible (☰ button) and the state is remembered. Site Settings is **not** in the sidebar — use the profile dropdown.
- **Hero Stats** moved into **Settings** (the standalone page was removed). Regular admins can add/edit tiles; only super admins can remove them.
- **Profiles:** Display Name, Email, Phone (10 digits) and Sex are now mandatory; password changes need a confirm field and must be 8+ chars with upper, lower, number and special character. Default avatars differ for Admin and Super Admin.
- **Dashboard:** stat cards, 12-month visitor chart, recent-activity feed, horizontal-bar download cards, browser donut chart, paginated per-item tables.
- **Upgrading an existing database:** run `migrations/004_admin_profile_fields.sql` then `migrations/005_admin_profile_extended.sql` (fresh installs don't need these — `schema.sql` already has everything).
