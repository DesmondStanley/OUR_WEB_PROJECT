# Community Management Platform (DCOMP207 Final Project)

PHP and SQLite. Continues Assignment 1. No frameworks or downloads needed.

## Run it
Needs PHP 8.1 or newer with pdo_sqlite and mbstring (both are on by default in current XAMPP).

- Terminal: open this folder, run `php -S localhost:8000 router.php`, visit http://localhost:8000
- XAMPP: copy the folder into `htdocs`, start Apache, visit http://localhost/platform

The database is created on the first visit. Make sure the folder and `uploads/` are writable.
If you copy your Assignment 1 `database.sqlite` here before the first visit, those accounts are kept.

## Before you submit
1. Edit your details at the top of `config.php` (they appear in the footer).
2. Change ADMIN_PASSWORD in `config.php` **before** the first visit, or change it in "Edit profile" after logging in.
3. Before publishing online, set DEMO_DATA to false and delete `database.sqlite` to start clean,
   or remove the demo accounts in Admin > Manage users (their password is listed below).

## Where is the database?
The database is a single SQLite file: **`platform/database.sqlite`** (next to `config.php`).
It is created automatically the first time you open the site, and old databases are upgraded automatically.
- To **look inside it**: install the free "DB Browser for SQLite" and open `database.sqlite`.
- The structure of all 11 tables is written out in `database/schema.sql`.
- To **start again from scratch**: stop the server, delete `database.sqlite`, start the server and reload the site.
- To **back it up**: copy `database.sqlite`.

## Resources that link to another website
Admin > Manage content > New resource > choose **Link to another website** and paste the address.
Members see a card showing the website, an "Open website" button (new tab), and can mark it completed when they return.

## Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | ChangeMe@2026 |
| Mentor | aminata@example.com | Member@2026 |
| Member | mariama@example.com | Member@2026 |

All sample people, events and posts are fictional demonstration data.

## Marking criteria map
| Criterion | Files |
|---|---|
| User registration | signup.php |
| Login | login.php |
| Member profiles and picture upload | profile.php, settings.php, members.php |
| Logout | logout.php |
| Dashboard | dashboard.php |
| Events and workshops | events.php, event.php |
| Resources and progress | resources.php, resource.php |
| Forum and mentorship | forum.php, post.php, mentorship.php |
| Admin panel and reports | admin*.php |

## Database tables
- users
- events, registrations (users and events, many to many)
- resources, progress (users and resources, many to many)
- posts, replies
- mentorships (mentor and mentee are users), messages
- activity, login_attempts

## Security
Password hashing, prepared statements, output escaping, CSRF tokens, session ID regeneration,
idle timeout, login attempt limit, role checks on the server, validated image uploads,
CSV formula protection, and web access blocked for the database.
