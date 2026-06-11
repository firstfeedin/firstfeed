# FirstFeed — Website Setup Guide

A full-stack site: static frontend + PHP/MySQL backend with booking system, contact & team-application forms, email alerts, and a password-protected admin dashboard.

## Folder structure

```
public_html/
├── index.html              ← the website
├── assets/                 ← css, js, images
├── api/                    ← form endpoints (contact, join, booking)
├── includes/               ← config + shared PHP (blocked from web access)
├── admin/                  ← admin dashboard
├── database.sql            ← run once to create tables
└── .htaccess               ← HTTPS redirect, security headers, caching
```

## One-time setup on Hostinger (about 10 minutes)

**1. Create the database**
hPanel → Databases → MySQL Databases → create a database + user (note the names; Hostinger prefixes them, e.g. `u123456_firstfeed`).

**2. Import the schema**
hPanel → phpMyAdmin → select your new database → Import → choose `database.sql` → Go.

**3. Edit `includes/config.php`**
Fill in the database name, user, and password from step 1.

**4. Set your admin password**
The default admin password is `ChangeMe@123` — **change it before going live**:
run `echo password_hash('YourNewPassword', PASSWORD_DEFAULT);` in any PHP runner (e.g. onlinephp.io) and paste the result into `admin_password_hash` in `includes/config.php`.

**5. Email notifications (recommended)**
Create `no-reply@yourdomain` in hPanel → Emails (free), and make sure `from_email` in config matches it. Notifications go to `notify_email` (currently firstfeedin@gmail.com).

**6. Domain references**
`index.html` uses `https://firstfeed.in/` in the canonical/OG tags and structured data. If your domain is different, find-and-replace it.

## Admin dashboard

`https://yourdomain/admin/` — manage bookings, inquiries, and team applications: change statuses, open WhatsApp chats directly from phone numbers, export each list to CSV. Login locks for 15 minutes after 5 failed attempts.

## Built-in protections

HTTPS redirect, security headers, honeypot anti-spam on all forms, per-IP rate limiting (5 submissions/hour), prepared statements everywhere, CSRF tokens on admin actions, `includes/` blocked from the web, output escaping in the dashboard.

## Things only you can do

- Replace the placeholder testimonials in `index.html` with real client reviews (search for "NOTE FOR OWNER").
- Add your Instagram/Facebook URLs (second "NOTE FOR OWNER" comment in the contact section).
- Delete the old `.private/` folder in hPanel if you're not using Hostinger's WordPress tools.
