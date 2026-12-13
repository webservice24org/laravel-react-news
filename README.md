# Laravel React News

A Bengali-first publishing platform built with Laravel 13, Inertia.js, React, and TypeScript. It combines a public news site with administration for newsroom content, homepage layouts, magazines, advertisements, SEO, and social cards.

## Contents

- [Requirements](#requirements)
- [Local installation](#local-installation)
- [First administrator](#first-administrator)
- [Daily operation](#daily-operation)
- [Social card templates](#social-card-templates)
- [Homepage and frontend settings](#homepage-and-frontend-settings)
- [Magazine editions and monthly archive](#magazine-editions-and-monthly-archive)
- [Roles and permissions](#roles-and-permissions)
- [Build, tests, and maintenance](#build-tests-and-maintenance)
- [Production checklist](#production-checklist)
- [Troubleshooting](#troubleshooting)

## Requirements

- PHP 8.3 or newer and the extensions required by Laravel and Composer packages
- Composer 2
- MySQL/MariaDB or SQLite
- Node.js and npm (Vite 7 toolchain)
- Apache/Nginx for hosting, or PHP's development server for local work

The application targets Laravel 13 and React 19. PHP 8.5 is within the Composer constraint.

## Local installation

### Windows CMD with XAMPP and MySQL

Run these commands from the project root, the folder containing artisan:

```bat
git clone https://github.com/webservice24org/laravel-react-news.git
cd laravel-react-news
composer install
npm install
copy .env.example .env
php artisan key:generate
notepad .env
```

Create a database in phpMyAdmin (for example, laravel_react_news), then set the matching values in .env:

```dotenv
APP_NAME="Laravel React News"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_react_news
DB_USERNAME=root
DB_PASSWORD=
```

Use the database credentials configured in your XAMPP installation. Then run:

```bat
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Open the URL Artisan prints (normally http://127.0.0.1:8000). With Apache, configure the virtual host document root to the project's public directory. Keep APP_URL consistent with the local URL you use.

### SQLite alternative

The checked-in .env.example defaults to SQLite. For a fresh SQLite setup, set DB_CONNECTION=sqlite and create the database file if necessary:

```bat
type nul >> database\database.sqlite
php artisan migrate
```

Do not use migrate:fresh on a database that contains data; it drops existing tables.

## First administrator

The DatabaseSeeder creates the default roles and a development administrator. On a new local database, run:

```bat
php artisan db:seed
```

The current development seed account is mdmhddin@gmail.com with password password. Change the password immediately after first local sign-in. Never leave this development password active on a deployed site. The seeder uses firstOrCreate, so it will not reset a password for an account that already exists.

Sign in at /login. Admin pages require authentication and permissions assigned to the account.

## Daily operation

### Create and publish news

Open **Admin → News Management → News Posts**.

- **Add New** opens the news editor. Enter the headline and article body, thumbnail, categories/tags, SEO details, and publication information.
- Choose the author and publishing status. Use lead/sub-lead controls when the article should appear in those homepage positions.
- Save or publish according to your newsroom process.
- Use a row's **⋯** menu to edit, change active status, delete when permitted, create a social card, or download a card from a saved template.
- Use search and filters to find stories. Bulk deletion requires the matching permission.

### Admin areas

- **News Management**: posts, categories, subcategories, tags, and comment moderation.
- **User Management**: accounts, active status, assigned role, and role permissions.
- **Frontend Settings**: homepage designs/builder, menus, logos, header and lead designs, and presentation settings.
- **Magazine Editions**: create weekly/monthly drafts, assign stories, review readiness, and explicitly publish/archive editions.
- **Advertisements**: manage campaigns and placements.
- **Pages / SEO Settings / Social Cards**: public pages, metadata, and reusable share-card templates.
- **Analytics**: available to accounts granted analytics access.

Menu visibility and server-side route access are permission-based. If an item is missing, ask an administrator to review the account's role and permissions.

## Social card templates

Reusable layouts are saved in the social_card_templates database table. A migration adds the Bazarzatkaran card; its background artwork is public/images/social-cards/bazarzatkaran-template.jpg.

### Edit or create a reusable template

1. Sign in with an account that has SEO management permission.
2. Open **Admin → Social Card Templates**.
3. Choose **New Template** to create a layout, or **Builder** beside an existing template to edit it.
4. In the canvas, arrange the background, image, title, logo, and other elements. Adjust the headline position, size, color, and alignment so Bengali headlines fit.
5. Preview with sample news and save. Reopen the template from the list to continue editing.

The Bazarzatkaran template starts with a 1254 × 1254 square canvas. Its featured image and title are editable elements, and the headline area sits over the lower part of the image. If replacing its background artwork, add the asset under public/ and set the public-relative image path in the template. Keep custom artwork in your release/deployment assets.

### Download a card for a news post

1. In **Admin → News Management → News Posts**, find the story.
2. Open the row's **⋯** menu and select **Download Social Card**.
3. The saved template renders with that article's headline and featured image, then downloads as an image.

The existing **Create Social Card** action and its three preset/Canva workflow are separate and remain available. Use **Download Social Card** to render from the saved reusable layout.

### Configure a different domain's brand

For separate installations on example1.com and example2.com, use a separate database and .env for each site. Run migrations on each installation, then configure its own logo and social-card template in Admin. This lets each independent deployment save its own template configuration. The Bazarzatkaran artwork is a project default; replace or edit it for another brand.

A single installation shared by several domains does not currently store templates per domain: templates are database-wide. Domain-specific branding in a shared multi-domain installation needs domain-aware tenancy/template selection.

## Homepage and frontend settings

- **Homepage Designs** lists available layouts and the active selection. Choose a design and click **Activate design** to change the public homepage.
- **Homepage Builder** manages supported homepage sections and their order/content.
- Layout settings govern supported elements such as ticker, lead stories, category navigation, edition selector, and advertisements.
- **Header Designs** selects the header layout and includes a visibility control for the public header.
- **Menu Manager**, **Logo Settings**, and **Frontend Settings** manage navigation, branding, and other site presentation options.

Reload the public homepage after a change. If cached views/assets are stale, use **Admin → Clear Cache** or the Artisan cache commands below.

## Magazine editions and monthly archive

The magazine workflow supports weekly and monthly editions. Creating drafts or assigning stories does not automatically publish an edition. Review it and explicitly publish when ready. Public edition keys look like weekly-2026-w50 or monthly-2026-12. The monthly news archive uses month-based URLs such as july-26; the selected month controls its heading and story list.

An unpublished or unavailable historical edition may correctly return 404. Keep publication state and feature flags aligned with the intended launch.

## Roles and permissions

Open **Admin → User Management → Roles & Permissions** or /admin/roles to review roles and assign available permissions. Open **Admin → User Management → Users** to assign an existing role and manage user status.

Default role names are:

- **Admin** — site and newsroom administration
- **Editor** — news editing and selected editorial tools
- **SEO Expert** — SEO and analytics tasks
- **Reporter** — create/edit own news posts
- **Subscriber** — dashboard access

Permissions also protect server routes. Assign only the access each staff member needs, and review role permissions before granting deletion, user management, homepage, advertisement, or social-card access. Default role mappings are in config/admin_access.php; role/permission assignments are stored in the permission tables.

## Advertisements

Open **Admin → Advertisements** to create and manage campaigns and placements. Confirm the selected homepage design has **Show advertisements** enabled. For magazine editions, review the edition layout and its assignments. Preview public pages on desktop and mobile after changing placements.

## Build, tests, and maintenance

Run commands from the project root:

```bat
:: Frontend TypeScript check and production build
npm run types
npm run build

:: PHP formatting check
vendor\bin\pint --test

:: Laravel tests
php artisan test

:: Clear and rebuild Laravel caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Composer scripts include composer test (Pint check and Laravel tests) and composer lint (formats PHP files and modifies them). GitHub Actions runs the repository lint and test workflows on changes.

## Production checklist

1. Set APP_ENV=production, APP_DEBUG=false, the real APP_URL, secure database credentials, mail settings, and required service credentials.
2. Keep .env, backups, private uploads, and secrets out of Git.
3. Point Apache/Nginx to public/, enable HTTPS, and configure Laravel storage/cache directories as writable.
4. Install dependencies using the deployment's lockfile process and build frontend assets.
5. Back up the database and uploaded files, then run php artisan migrate --force.
6. Run php artisan storage:link if the public storage symlink is missing.
7. Cache configuration/routes/views only after correct production environment values are loaded.
8. Verify login, role-based menus, news, homepage design, ad placements, social-card downloads, and magazine/archive URLs.
9. Keep a rollback release and tested database restore available. Never run migrate:fresh in production.

## Troubleshooting

- **Vite manifest missing**: run npm install and npm run build.
- **Database connection error**: verify DB_CONNECTION, database name, MySQL service, and credentials; then run php artisan config:clear.
- **Uploaded images are broken**: check php artisan storage:link, public/storage, and storage/ permissions.
- **Admin menu missing/access denied**: verify the user is active, has the expected role, and that role grants the route permission.
- **Template or logo missing**: check migrations, Social Card Templates, the image path under public/, and logo settings.
- **Stale UI after deployment**: rebuild assets, then run php artisan optimize:clear and recreate only the deployment's required caches.

## License

Review the repository license and third-party dependency notices before redistributing or deploying.
