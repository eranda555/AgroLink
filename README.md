# AgroLink

AgroLink connects Sri Lankan farmers, buyers and investors. Visitors can browse farm-gate produce, compare prices and available quantities, and explore cultivation projects.

[Homepage](http://localhost/AgroLink/index.php) · [Marketplace](http://localhost/AgroLink/marketplace.php) · [Requirements](docs/AgroLink_SRS.pdf) · [Data dictionary](docs/AgroLink_Data_Dictionary.docx)

## Current features

- **Homepage** — Live platform counts, produce search, cultivation highlights and a scroll-responsive farm photograph with reduced-motion support.
- **Marketplace** — Server-rendered listings with live search, category, district, price and quantity filters, sorting, pagination and shareable URLs. Quick view shows product details and lets visitors save listings for the current browser tab.
- **Product details** — Open [a sample listing](http://localhost/AgroLink/product.php?id=1) to preview its image, see the farm and district, and browse related produce. Owners can change the unit price from their dashboard.
- **Order requests** — A buyer can request at least one unit. Submitting reserves stock immediately, records the price and quantity, and creates a farmer notification. The buyer dashboard shows recent orders.
- **Accounts** — Farmers, buyers and investors can register, sign in and access a dashboard. Administrators can download an XML platform snapshot.

Order requests start as pending. Farmer acceptance, cancellation, stock release and dispatch management are still pending implementation. The database also models harvest procurement, cultivation planning and funding agreements. Project progress shows agreed support.

## Run locally with XAMPP

Use Apache, PHP 8.x with PDO MySQL and SimpleXML, and MySQL 8.0.16 or later for the supplied schema. The frontend uses HTML, CSS, Bootstrap 5, JavaScript and jQuery. No frontend build step is required.

1. Start Apache and your database server. If MySQL runs separately from XAMPP, use its configured port and avoid starting two servers on the same port.
2. For a fresh installation, place the PHP pages, root `.htaccess`, and the `api/`, `assets/`, `config/` and `includes/` folders directly in `C:\xampp\htdocs\AgroLink\`. Keep the Git repository, SQL files and university documents outside the public web directory.
3. For a new database, open [phpMyAdmin](http://localhost/phpmyadmin/) and import [agrolink.sql](database/agrolink.sql) first. It creates the `agrolink` database and 22 tables. Import [seed.sql](database/seed.sql) once to add sample farms and produce. **Skip both imports if the database is already populated.**
4. Check the connection settings below, then open [AgroLink](http://localhost/AgroLink/index.php).
5. [Register a test account](http://localhost/AgroLink/register.php). The sample farmers have no usable passwords. Administrator registration is unavailable on the public form.

If your Git checkout and XAMPP folder are separate, saving changes in the checkout does not update the running site automatically. Confirm the served path before replacing files.

### Database configuration

[config/db.php](config/db.php) reads these environment variables from the PHP server process.

| Variable | Local default |
| --- | --- |
| `AGROLINK_DB_HOST` | `127.0.0.1` |
| `AGROLINK_DB_PORT` | `3306` |
| `AGROLINK_DB_USER` | `root` |
| `AGROLINK_DB_PASSWORD` | Empty |

The defaults are for local development only. Use a dedicated database account for a shared installation. Keep credentials out of Git and restart Apache after changing its environment.

## Check the installation

| Test | Expected result with the sample data |
| --- | --- |
| Search for `beans` on the homepage | One listing from Nuwara Eliya |
| Open [Badulla listings](http://localhost/AgroLink/marketplace.php?district=Badulla) and refresh | The district filter stays selected and Tomatoes appears |
| Clear filters and choose **80 kg or more** | Three listings |
| Open **View product** and press Escape | The dialog closes and focus returns to the button |
| Sign in, open the dashboard and log out | The navigation reflects the current session |

For a **404**, check that `index.php` is directly inside the served AgroLink folder. If the catalog is unavailable, check the database service, connection settings and schema import. If the catalog is empty, check whether the sample data was imported before running the seed script again.

## Data endpoints

- [GET api/get_products.php](api/get_products.php) returns JSON with `items`, `total`, `page`, `totalPages` and `pageSize`. The marketplace displays six listings per page. The homepage uses `view=home` for its own response format.
- [GET report.php](report.php) downloads an XML snapshot for signed-in administrators.

Example [marketplace query](http://localhost/AgroLink/api/get_products.php?district=Badulla&availability=80&sort=asc&page=1) for lots of at least 80 kg in Badulla, sorted by price.

## Project guide

| Location | Contents |
| --- | --- |
| [index.php](index.php) and [marketplace.php](marketplace.php) | Public pages |
| [includes/](includes/) | Shared navigation, footer, session handling, accounts and catalog queries |
| [assets/](assets/) | Styles, scripts, fonts, images, tour video and captions |
| [database/](database/) | Schema and sample records |
| [docs/](docs/) | [SRS](docs/AgroLink_SRS.docx), [sitemap](docs/AgroLink_System_Sitemap.md), [wireframes](docs/AgroLink_UI_Wireframes.md) and [use cases](docs/agrolink_uml_use_case_diagram.png) |
| [diagrams/](diagrams/) | System architecture, activity diagrams and entity relationships |
