# FirstFeed — Project Guide

## What this project is
A lactation consultant / breastfeeding support website (`firstfeed.in`).
Static HTML frontend + PHP/MySQL backend hosted on Hostinger.

## Stack
- **Frontend:** `index.html` + `assets/css/style.css` + `assets/js/main.js`
- **Backend:** PHP 8+ with PDO/MySQL, no framework
- **Database:** MySQL via Hostinger hPanel (schema in `database.sql`)
- **Hosting:** Hostinger shared hosting

## Folder structure
```
public_html/
├── index.html              ← single-page frontend
├── assets/                 ← css, js, images
├── api/                    ← form endpoints (contact, join, booking)
│   ├── booking.php
│   ├── contact.php
│   └── join.php
├── includes/               ← shared PHP (blocked from web)
│   ├── config.php          ← DB creds, email config, rate-limit settings
│   ├── db.php              ← PDO singleton
│   ├── helpers.php         ← rate limiting, honeypot, validation, email notify
│   └── auth.php            ← admin session, login lockout, CSRF tokens
├── admin/
│   ├── index.php           ← password-protected dashboard
│   └── export.php          ← CSV export
└── database.sql            ← run once to create all tables
```

## Database tables
| Table | Purpose |
|---|---|
| `inquiries` | Contact form submissions |
| `applications` | Team join applications |
| `bookings` | Home-visit / consultation bookings |
| `submission_log` | Per-IP rate limiting log |

## Security measures
- Honeypot field (`website`) on all public forms
- Per-IP rate limiting: 5 submissions/hour (configurable in `config.php`)
- Prepared statements on all DB queries
- CSRF tokens on admin status-update forms
- `includes/` blocked from web via `.htaccess`
- Admin login lockout: 15 min after 5 failed attempts

## Configuration (before going live)
1. Fill in DB credentials in `includes/config.php` (`CHANGE_ME_*` placeholders)
2. Change admin password hash in `config.php` (default: `ChangeMe@123`)
3. Replace placeholder testimonials in `index.html` (search `NOTE FOR OWNER`)
4. Add real Instagram/Facebook URLs (second `NOTE FOR OWNER` comment)

## Features
- **Booking form** — service, preferred date/slot, area, notes → `bookings` table
- **Contact form** — name, phone, email, message → `inquiries` table
- **Join form** — name, phone, email, qualification → `applications` table
- **Admin dashboard** — tab view of all 3 tables, status dropdowns, WhatsApp deep-links, CSV export
- **Email notifications** — owner notified on every new submission via PHP `mail()`

---
<!-- AUTO-UPDATED BY CLAUDE — new features are appended below this line -->

## Frontend redesign — Apple design language (2026-06-10)

Full visual restyle of `index.html` + `assets/css/style.css` based on `DESIGN-apple.md`.

**Design system applied:**
- Single accent: vivid raspberry `#db2777` (`--accent`) — every interactive element, nothing else
- Alternating tile rhythm: dark hero → white → parchment → white → dark → parchment → white → parchment → parchment footer
- Typography: Inter as SF Pro substitute; hero 56px/600/−0.28px, section subtitles 21px/300 (lead-airy), body 17px/400/−0.374px, footer links 2.41 line-height
- One shadow system-wide: `rgba(0,0,0,0.22) 3px 5px 30px` on the baby photo only
- Pill grammar: every CTA at `border-radius: 9999px`; `transform: scale(0.95)` on press

**New components added:**
- `.eyebrow` — small uppercase raspberry label above section headlines (added to all sections)
- `.hero-kicker` — muted uppercase service tagline above the hero h1
- `.stats-bar` — 4-column trust-signals row (500+ families, 24–48h response, 4 services, 1-week follow-up) between hero and services
- Featured testimonial: first `.testimonial-card` spans full grid width at 28px/300

**Files changed:**
- `assets/css/style.css` — full rewrite; see design tokens in `:root`
- `index.html` — eyebrow spans added to all sections, stats bar inserted after hero, featured testimonial layout, hero kicker added
