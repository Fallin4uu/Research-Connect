# ResearchConnect

A website where researchers find the people and the money their projects are missing. Researchers post projects, collaborators join teams, and investors pledge funding.

Built with plain PHP, MariaDB, CSS and JavaScript. No framework and nothing to compile.

## What it does

**Everybody**
- Explores a live map of projects and the people working on them. Pick a skill, and lines lead to the projects that need it.
- Searches projects by word, field, stage and university. Results change while you type.
- Follows the updates, teams and reviews of every project.

**Researchers**
- Post projects with a goal, a last day for pledges and the skills they need.
- Accept or decline people who want to join, post updates, and see every pledge.

**Collaborators**
- Ask to join a project, take a request back, or leave a team.
- See projects that need exactly the skills in their profile.

**Investors**
- Pledge an amount and see at once what it changes. Withdraw a pledge while the project is still open.
- Read the news of the projects they support.

**Members**
- Write to each other, with inbox, sent, trash and search.
- Have a profile with photo and skills, save projects for later, and review finished projects and teammates.

**Admins**
- Hide projects, suspend accounts, make one-time password links and read contact messages.

**Security**
- Passwords are hashed, every form carries a token, and every query is a prepared statement.
- After eight wrong passwords an account's login pauses for 15 minutes.
- Uploaded photos are checked by their content and get a new name.

## Run it on your computer

1. Install [XAMPP](https://www.apachefriends.org/) with PHP 8.2 or newer, and start Apache and MySQL.
2. Put this folder in `htdocs`, for example `C:/xampp/htdocs/research-connect`.
3. Open http://localhost/phpmyadmin, choose **Import**, and import `research_connect.sql`.
   If you already have an older `research_connect` database, import `upgrade.sql` instead. It keeps your data.
4. Open http://localhost/research-connect

The connection settings are at the top of `includes/app.php` and already match a new XAMPP installation. To use another database server, set the environment variables `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME`.

## Demo accounts

All of them use the password `password123` and the page `login.php`.

| Role | Email |
| --- | --- |
| Researcher | alim@demo.com |
| Collaborator | collaborator@demo.com |
| Investor | investor@demo.com |
| Admin | admin@demo.com |

Every person, project, pledge and review in the database is a sample. Delete these accounts before you put the site online.

## Where things are

| Folder or file | What is in it |
| --- | --- |
| `includes/app.php` | Database, search, login checks and other shared code |
| `includes/layout.php` | The top bar, footer, project cards and other shared pieces |
| `style.css`, `site.js` | All styling and interaction, including the map |
| `api/` | The scripts that forms and buttons are sent to |
| `admin.php` | The admin area |

## Not included

- The site takes no money. A pledge is a promise, and the two sides arrange the payment.
- It sends no email. News arrives in the messages on the site.

Designed and built by [Ashfaq Rahman Khan Araf](https://ashfaqaraf.github.io).
