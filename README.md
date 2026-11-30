# DTech Peer Learning

A gamified peer-learning forum for DTech Private Complete High School in Quezon City. Learners ask questions, post solutions and earn XP. Subject teachers verify useful answers. The ICT coordinator manages accounts, rank thresholds and moderation privileges.

## Open the finished system in XAMPP

1. Use XAMPP with PHP 8.1 or later, mysqli with mysqlnd, mbstring and MariaDB. Start **Apache** and **MySQL**.
2. Extract the ZIP into the active XAMPP installation's htdocs folder. Check that the path ends in **htdocs/dtech/index.php**. When updating a previous copy, back up custom settings and the database first.
3. Open **http://localhost/phpmyadmin/**. Use **Import** and choose the appropriate SQL file below. phpMyAdmin must allow creation of triggers. Use an account with CREATE ROUTINE privileges for the SQL test script.
4. Open **http://localhost/dtech/** and use a local demo login from the table. With a custom Apache port, include it in both URLs. The app runs entirely on the local server.
5. To use the school logo, place it at **assets/img/logo.png**. The navigation, login and print header show the DTech wordmark until then.

| Database state | Import |
|---|---|
| Fresh installation | Import database.sql once into a fresh instance of dtech_peerlearn. The script creates the database and all fixture data. |
| Existing Stage 1 or Stage 2 database | Import migrations/from-stage-1.sql once. It preserves users, questions, answers, XP logs and ranks, and records the original award amounts used for reversals. |
| Current final database | Start the services and open the site. No import is needed. |

Configuration defaults to localhost, port 3306 and XAMPP's local root account with an empty password. Override DTECH_DB_HOST, DTECH_DB_PORT, DTECH_DB_NAME, DTECH_DB_USER, DTECH_DB_PASS and DTECH_BASE_URL through environment variables or adjust config/config.php. BASE_URL defaults to /dtech. PHP and database sessions use Philippine time. Seed accounts are for local development only.

## Demo accounts

| Role | Username | Password |
|---|---|---|
| ICT coordinator | admin | admin123 |
| Mathematics and Science teacher | teacher | teacher123 |
| Event Driven Programming and Computer Programming (OOP) teacher | teacher2 | teacher123 |
| Novice learners | 990000000001 through 990000000005 | learner123 |
| Study Buddy | 990000000006 | learner123 |
| Peer Tutor | 990000000007 | learner123 |
| Grand Scholar | 990000000008 | learner123 |

## Try a complete learning interaction

1. As learner 990000000001, ask a Mathematics question. The signed-in learner earns 5 XP.
2. In another browser profile, sign in as learner 990000000007. This account starts at 305 XP. Answer the new question to earn 10 XP.
3. Sign in as a third learner, open the question and upvote the solution. The answer author gains 5 XP. Removing the vote reverses the original award.
4. As teacher, open the review queue and verify the solution. The answer author gains 50 XP. Open the question to remove verification and reverse the award.
5. Return to the answer author's profile to see the balance, activity and XP history. For a quick promotion demonstration on the demo database, an admin can lower the Grand Scholar threshold to 350 before verification. The learner then sees a promotion on their next page load. The rank persists after a reversal.
6. As a Peer Tutor, use **Report this post** on a peer contribution. As a Grand Scholar, use **Hide pending review**. The assigned teacher or admin can review, unhide, resolve or remove it from **Moderation**.

The forum supports subject and grade filters, keyword search and eight questions per page. Verified answers appear first, followed by the most upvoted. Forms work without JavaScript. With JavaScript enabled, verification and voting update in place.

## Leaderboard

Open Leaderboard from the signed-in navigation. The school and grade views rank active learners by current XP. Tied learners share a place and are listed alphabetically. The podium highlights the first three listed learners. The standings expand to include the entire group.

## How XP and permissions work

Defaults live in config/evolution.php. The original award is stored with the vote or verification so a reversal returns the exact amount even after settings change. All awards are recorded in xp_logs. Its AFTER INSERT trigger locks the learner’s stats, applies the signed amount with a zero floor, looks up the highest qualifying tier and only promotes. Account creation initializes learner_stats automatically.

The default rank thresholds are 0, 100, 300 and 600 XP. The admin can edit titles, thresholds, frame themes and privileges. Changes to thresholds apply on the next XP event. A teacher can verify or moderate only in assigned subjects. A learner cannot vote on their own answer, vote on answers to their own question, or award vote XP to a self-answered question. Moderation removal deletes the content and updates the count of existing verified answers. Historical contributions remain in the XP ledger.

Subjects and supported grades are in config/content.php. The four keys in evolution_tiers are stable. Frames and rank badges follow the configured CSS theme. All eight seed learners are fictional. The fixture includes 12 questions, 25 answers, 29 votes, 17 verifications and an open flag.

## Verification

On a fresh local fixture, import **tests/evolution.sql** through phpMyAdmin or the MariaDB client. It checks all four ranks, seed balances, promotion at exactly 100, 300 and 600 XP, a negative reversal, the zero floor and an edited threshold. Its test changes are rolled back.

From the project directory in Windows, run:

```powershell
C:\xampp\php\php.exe tests\interact_test.php
```

Adjust the PHP path to match your installation. The CLI test uses temporary fixture records within a rolled-back transaction. It checks self-voting, question-author voting, duplicate voting, verification outside the teacher's subjects, CSRF failure, XP reversal, promotion persistence, verification counters and hidden-answer voting. For the default promotion assertion, use the seeded XP settings. PHP syntax and fresh database import checks were run at each build checkpoint.

## Source structure (readability refactor)

The public PHP files are request handlers: they load dependencies, check permissions,
process input, prepare page data and include the shared layout and page template.
The original URLs, schema, CSS class names and permission rules are retained.

```text
dtech/
  admin/              Administrator request handlers
  teacher/            Teacher request handlers
  api/                Interaction endpoint (JSON or normal form response)
  config/             Database settings, subject lists and XP constants
  includes/
    auth.php          Session, authentication, role checks and CSRF
    db.php            Prepared statements and database connection
    helpers.php       Request input, output escaping, URLs and flash messages
    forum-data.php    XP logging, transactions, post tickets and forum helpers
    interactions.php  Voting and teacher verification rules
    moderation.php    Post moderation rules and controls
    account-admin.php Shared account-management request logic
    header.php        Shared document header and layout
    nav.php           Role-specific navigation and viewer rank
    footer.php        Shared footer and promotion dialog
    answer-controls.php  Shared vote and verification controls
    icons.php         SVG icon helper
    views/            Protected page templates (HTML and display logic)
  assets/             Existing CSS, JavaScript, logo and local fonts
  migrations/         Database upgrade SQL
  tests/              Database and interaction tests
  database.sql        Original database schema and local fixture
```

Example: to change the forum's filtering, edit `forum.php`. To change how the
forum looks, edit `includes/views/forum.php` and `assets/css/forum.css`.
For account management, the two role entry points share `includes/account-admin.php`
and `includes/views/account-admin.php`; do not duplicate the permission checks.
Templates are included in the request handler's scope and are not public endpoints.
The shared header currently initializes `$viewerRank` via `nav.php`; forum milestone
queries therefore run after that header is included. CSS override order is retained
intentionally to avoid changing the existing appearance.

### Updating an existing installation

Back up the current directory and keep your database and local configuration.
Replace the source directory with this copy (or copy the source files over it).
No database import or migration is needed solely for this readability refactor.
If you previously customized `config/config.php`, preserve those settings.

## Files by stage (original development history)

| Stage | Files added or updated |
|---|---|
| 1 · Foundation | database.sql, config/{config,content,evolution}.php, includes/{db,auth,helpers}.php, assets/css/base.css, tests/evolution.sql, README.md. Retained includes/icons.php and assets/fonts. Removed old enrollment index, fees configuration and school imagery. |
| 2 · Access and layout | index.php, login.php, logout.php, includes/{header,nav,footer}.php, assets/css/login.css, forum.php, profile.php, teacher/{queue,moderation}.php, admin/{dashboard,tiers,learners,teachers}.php and dashboard shells. |
| 3 · Forum | includes/forum-data.php, forum.php, ask.php, question.php, assets/css/{forum,ask,question,base}.css. |
| 4 · Interactions | api/interact.php, includes/{interactions,answer-controls,header,nav,footer,forum-data}.php, question.php, assets/js/interact.js, assets/css/{tiers,base}.css, database.sql. |
| 5 · Profiles and moderation | profile.php, teacher/{queue,moderation}.php, includes/moderation.php, question.php, assets/css/{profile,queue,moderation}.css. |
| 6 · Administration | admin/{dashboard,tiers,learners,teachers}.php, includes/{account-admin,auth}.php, assets/css/{dashboard,tiers-admin,learners,teachers,base}.css. Removed temporary dashboard-shell.php. |
| 7 · Integration | tests/interact_test.php, migrations/from-stage-1.sql, Apache access files, interaction, layout and moderation refinements, README.md. |

The release was exercised with PHP 8.4.27, MariaDB 11.8.9 and Chromium at a 360-pixel viewport. Checks covered fresh installation, upgrade from Stage 1, all three sign-ins, CSRF rejection, role restrictions, posting and answering, voting, verification with and without JavaScript, account administration, moderation, the author’s level-up dialog and retained ranks after XP reversals.

## Railway deployment

The Dockerfile runs PHP 8.3, Apache, mysqli and mbstring. Create a MySQL service and link its connection variables to the DTech service: DTECH_DB_HOST, DTECH_DB_PORT, DTECH_DB_NAME, DTECH_DB_USER, DTECH_DB_PASS. Set DTECH_BASE_URL to `/` for domain-root deployment. Import `deploy/production.sql` once into the empty MySQL database (not the local demo fixture). It contains the original schema and rank defaults but no demo users. Set a unique DTECH_ADMIN_PASSWORD in Railway and run `php deploy/create-admin.php` in the app service as a pre-deploy command after importing the schema. Remove that password variable and pre-deploy command after successful bootstrap. Generate a public domain only after confirming the login works and no demo accounts exist. Never commit live credentials or real learner records.
