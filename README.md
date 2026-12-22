# TogetherThrives
2nd Year CS Grp Project

# About TogetherThrives

TogetherThrives is a **centralised disaster response and community support
system** for Sri Lanka. When a flood, landslide, cyclone or fire hits, the help a
community needs - volunteers, relief goods, money, blood - is usually spread
across phone calls, social media posts and separate organisations. TogetherThrives
brings it onto one platform, where every account and every post is checked by an
administrator before anyone else sees it, so the public can trust what they read.

It is built in PHP 8 and MySQL on a custom MVC, with no framework.

## What the system does

The platform has four modules, one per group member, plus shared features.

| Module | What it is for |
|---|---|
| **Cleanup & Volunteering** | Organisations and Grama Niladhari officers run cleanup campaigns for disaster-hit areas. Volunteers join, are checked in on the day, chat in the campaign's group chat, rate the campaign and receive a participation certificate. The organiser publishes an impact report. |
| **Item & Fund Donation** | Organisations, Grama Niladhari officers and the administrator post relief requests for goods or money. Donors reserve item quantities or pay into a fund (sandbox payment with a receipt). The requester confirms what arrived and publishes the outcome. |
| **Blood Donation** | Blood banks, organisations and Grama Niladhari officers run blood camps; registered users can post critical blood requests for emergencies. Donors answer the camp's medical screening form, which scores their eligibility automatically. Donations are recorded and certificates issued. |
| **Reuse Item Donation** | A household lists something it no longer needs and another member requests it. A disaster-affected requester attaches a Grama Sevaka letter; the donor reads it and chooses the recipient. The two talk through in-app messages and either side can mark the item handed over. |

Shared across the platform:

- **Disaster reports** filed by Grama Niladhari officers and the administrator
- **Dengue alerts** for high-risk districts, with photos and cleanup recommendations
- **Announcements** and in-app **notifications**, with district-based alerts when a campaign or critical request is approved
- **Text-only messaging** - one-to-one for reuse, group chats for cleanup and blood campaigns
- **Donations to the platform** itself, from the Support page
- **Report a problem** and complaints handling
- Account emails (confirmation, password reset, approval decisions) when mail is configured in `.env`
- English, Sinhala and Tamil on the shared screens, and a dark mode

## Who the users are

| User | Who they are | What they can do |
|---|---|---|
| **Community Member** | A member of the public | Volunteer at cleanup campaigns, donate items or money to relief requests, donate blood, give and request reuse items, post critical blood requests, message and get notified |
| **Organization** | A non-profit or community group | Run cleanup campaigns and blood camps, post relief requests and critical blood requests, publish outcomes. Organisations do not donate blood or use the reuse module - that is person to person |
| **Grama Niladhari (GN) officer** | The government officer for a GN division | File disaster reports, recommend cleanup priorities and confirm campaigns in their division, run cleanup campaigns and blood camps, post relief requests |
| **Blood Bank** | A hospital or national blood bank | Run blood camps, record donations, post critical blood requests and publish camp outcomes |
| **Administrator** | The platform team | Approve or reject every account and every post, manage and suspend accounts, raise dengue alerts, publish announcements, handle complaints, read analytics and system logs |

**Nothing goes public without approval.** Every new account (community members
included) waits for an administrator after confirming its email, and every post -
cleanup campaign, relief request, blood camp, critical blood request, reuse
listing and disaster report - is reviewed before it is published. Editing an
approved post sends it back for review.

## The team

| Member | Module | Shared functionality |
|---|---|---|
| Dilsha | Cleanup & Volunteering | Report a problem; district notifications for approved cleanup campaigns; GN cleanup priorities and campaign confirmation |
| Janudi | Item & Fund Donation | Sandbox payments and receipts; donating to the platform; Sinhala language support |
| Shenol | Blood Donation | In-app text messaging and group chats; My Activities; district notifications for approved blood camps and critical requests |
| Janagan | Reuse Item Donation | Registration, sign-in and sessions; account and content verification; all admin screens (accounts, admin management, disaster reports, dengue alerts, announcements, complaints, system logs); profile, settings and notifications; email delivery; Tamil language support |

---

# TogetherThrives - Local Setup Guide (XAMPP / WAMP)

This guide explains how to set up and run the TogetherThrives project locally using **XAMPP or WAMP**.

The recommended setup for this project is:

- **Apache** → runs the application
- **MySQL / MariaDB** → stores the database
- **phpMyAdmin** → imports and manages the database
- **Composer** → installs PHP dependencies

---

# 1. Prerequisites

Install:

- XAMPP **or** WAMP
- Git
- VS Code (recommended)

After installing XAMPP/WAMP, make sure PHP and MySQL are available.

Check PHP:

```bash
php -v
```

---

# 2. Download / Clone the Project

Clone the GitHub repository:

```bash
git clone https://github.com/janagan2k04/together-thrives.git
```

You can also download the repository as a ZIP from GitHub and extract it.

---

# 3. XAMPP Setup

If you are using **XAMPP**, the project must be placed inside:

```text
C:\xampp\htdocs\
```

After cloning or extracting, the final structure should be:

```text
C:\xampp\htdocs\tt\
```

For example:

```text
C:\xampp\htdocs\tt
│
├── app
├── config
├── database
├── docs
├── public
├── resources
├── storage
├── UI
├── .env.example
├── composer.json
└── ...
```

> **Important:** The project folder name can be `tt`. If you use another folder name, change the URL accordingly.

---

# 4. WAMP Setup

If you are using **WAMP**, place the project inside:

```text
C:\wamp64\www\
```

The final structure should be:

```text
C:\wamp64\www\tt\
```

For the rest of this guide, `tt` is used as the project folder name.

---

# 5. Start XAMPP / WAMP

## XAMPP

Open **XAMPP Control Panel**.

Start:

```text
Apache
MySQL
```

Both services should show as running.

## WAMP

Open WAMP and wait until the WAMP icon becomes **green**.

This means the required services are running.

---


# 7. Create the `.env` File

If the repository contains `.env.example`, create `.env` from it.

The `.env` file contains local configuration such as database credentials.

---

# 8. Configure the Database

Open the `.env` file.

Update the database settings according to your local MySQL configuration:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=togetherthrives
DB_USERNAME=root
DB_PASSWORD=
```

For the default XAMPP/WAMP MySQL setup:

```text
Username: root
Password: empty
```

If your MySQL has a password, enter it as:

```env
DB_PASSWORD=your_password
```

---

# 9. Open phpMyAdmin

Open your browser and go to:

```text
http://localhost/phpmyadmin
```

This works with both XAMPP and WAMP in a standard setup.

---

# 10. Create the Database

In phpMyAdmin:

1. Click **New**.
2. Create a database named:

```text
togetherthrives
```

3. Select the database.

The database name must match the value in `.env`:

```env
DB_DATABASE=togetherthrives
```

---

# 11. Import the Database

The whole database is **one file**:

```text
database/
    togetherthrives-full.sql   <- import this, and nothing else
```

It creates the `togetherthrives` database, all 48 tables, and the seed rows.
Every schema change made during the project - the old `migrations/` files and
the 2026-09-21 and 2026-10 upgrades - is already folded into it.

In phpMyAdmin:

1. Click **Import** (no database needs to be selected - the file creates it).
2. Click **Choose File** and select `database/togetherthrives-full.sql`.
3. Click **Import / Go**.
4. Wait until phpMyAdmin confirms that the import was successful.

> **Import through phpMyAdmin, not the `mysql` command line.** On this XAMPP
> build piping a file into `mysql` has taken the MariaDB server down mid-`ALTER`.
> phpMyAdmin's Import tab goes through Apache and is safe.

**For a fresh database only.** If `togetherthrives` already has tables, the
import stops at the first `CREATE TABLE` with "table already exists". To start
over, drop the `togetherthrives` database in phpMyAdmin first, then import.
A database from before 2026-10 that shows `Unknown column` on a page is fixed
the same way: drop it and re-import (this wipes anything created in the app).

The seed rows are the districts, cities, item categories, default screening
questions, and the **six demo accounts** in section 13 - all active and
admin-verified, so the system is demonstrable the moment the import finishes.
It seeds no content: no campaigns, no items, no donation requests. Those are
created through the app.

**`cities` holds one row per district** - 25 rows, each named after its district,
mirroring `districts` one for one. Every form on the site asks for a **district**;
the column and the table keep the name `city_id` / `cities` only because six
tables carry that foreign key.

After importing, the tables appear under:

```text
togetherthrives
```



# 12. Run TogetherThrives Using XAMPP/ WAMP

If you want to access the project directly through Apache:

Open your browser and go below page:

```text
http://localhost/tt/public/index.php
```


---

# 13. Sign In Accounts

Sign in at `http://localhost/tt/public/login`.

**All six accounts come from the seed file.** Importing `togetherthrives-full.sql`
on a fresh machine gives you every account below, already `active`
and already admin-verified - there is nothing to register and nothing to
approve before you can demonstrate the system.

| Name | Role | Email | Password |
|---|---|---|---|
| Platform Super Admin | Administrator | `admin@togetherthrives.com` | `Password@123` |
| Keerthy Ganesh | Community Member | `keerthy@test.com` | `Password@123` |
| Janindu Perera | Community Member | `janindu@test.com` | `Password@123` |
| Hope Foundation Lanka | Organization | `hope@test.com` | `Password@123` |
| Ajmal Riyaz | Grama Niladhari | `ajmal@test.com` | `Password@123` |
| National Blood Bank Colombo | Blood Bank | `bank@test.com` | `Password@123` |
.
