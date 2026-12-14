# Mati Groom & Glow

Barbershop and salon locator for Mati City, Davao Oriental. This project uses PHP 8+, MySQL, PDO, and Leaflet/OpenStreetMap. Shop listings must be submitted by owners and approved by an administrator. No real business listings are included in the sample data.

## Run with XAMPP

1. Put the project in `C:\xampp\htdocs\mati-groom-glow`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `mati_groom_glow`, and import `database/schema.sql`.
4. Import `database/seeders.sql`. This seeds only the generic Barbershop and Salon categories; it does not add shops, addresses, prices, or contact details.
5. In PowerShell, from the project directory, apply the additive compatibility migration:

   ```powershell
   & 'C:\xampp\php\php.exe' '.\database\migrate.php'
   ```

   This adds fields missing from the older project schema and creates the password-reset token table without deleting existing rows.
6. Check the credentials in `config/database.php`. Defaults are `127.0.0.1:3306`, database `mati_groom_glow`, user `root`, and an empty password. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` environment variables to override them.
7. Configure password-reset email delivery: set `APP_URL` to the absolute public URL ending in `/public` and `MGM_MAIL_FROM` to a valid sender address. Configure PHP `mail()` with a local sendmail service or SMTP relay, then restart Apache. Keep mail credentials out of source control. Reset requests show a generic confirmation to avoid revealing registered email addresses.
8. Open `http://localhost/mati-groom-glow/public/`.
9. Test the local database connection at `http://localhost/mati-groom-glow/database/database-test.php`.

The CLI migration can also be run after setting `DB_*` environment variables if your MySQL credentials differ from the XAMPP defaults.

## Create the first administrator

The admin-creation command runs only from the CLI, refuses to create another admin once one exists, and takes the password from a temporary environment variable. It does not ship with a default admin or password.

In PowerShell, run from the project directory:

```powershell
$secure = Read-Host 'New administrator password (12+ characters)' -AsSecureString
$pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
try {
    $env:MGM_ADMIN_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer)
    & 'C:\xampp\php\php.exe' '.\database\create-admin.php'
}
finally {
    Remove-Item Env:\MGM_ADMIN_PASSWORD -ErrorAction SilentlyContinue
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer)
}
```

The command prompts for the administrator name and email. Use the same `DB_*` environment values as the application if needed.

## Modules and routes

- **Customers:** `public/register.php`, `public/login.php`, and customer dashboard, map, shop details, and profile under `resources/views/customer/`. Both the customer locator and homepage map preview combine approved shops with a separately cached (24-hour) OpenStreetMap Overpass lookup, with stale data up to seven days old clearly labeled. All markers are filtered to the sourced Mati City boundary. External places are labeled as unregistered/unverified, are never imported or approved automatically, and may be incomplete or temporarily unavailable.
- **Shop owners:** register as an owner, then use the owner dashboard to submit shops, edit business details, manage services, and upload photos. Shop edits return to pending review.
- **Account security:** logged-in customers, owners, and administrators can change their password from the navigation. The form verifies the current password and confirms the new one; passwords remain hashed.
- **Forgot password:** the login page links to a one-time email reset flow. Reset tokens are randomly generated, stored only as hashes, expire after one hour, are rate-limited per account, and are deleted after use. Configure `APP_URL`, `MGM_MAIL_FROM`, and PHP mail delivery as described above.
- **Shop locations:** owners can click the Leaflet/OpenStreetMap picker on the add/edit shop forms to set a correct location, or enter both coordinates. Leaving both coordinate fields blank does not assign a default location.
- **Administrators:** create the first admin using the CLI instructions, then use the admin dashboard to manage accounts, shops, approvals, and reports.
- **JSON API:** `login.php` and `register.php` provide JSON auth; `shops.php` lists approved shops; `shop.php`, `services.php`, `reviews.php`, and `users.php` provide role-checked CRUD operations; `logout.php` ends an API session. Mutating API requests require a logged-in session and the `X-CSRF-Token` header.

These are same-origin browser APIs, so they use the session cookie plus CSRF protection. Do not embed a shared API key in browser JavaScript; the existing legacy `api_keys` table is not used by these endpoints.

## Security notes

- Passwords use `password_hash()` and `password_verify()`.
- Registration confirms the password before creating an account; password visibility controls never reveal values unless the user chooses to show them.
- PDO uses MySQL prepared statements, exception mode, `utf8mb4`, and native prepared statements.
- Sessions use strict mode, HTTP-only cookies, `SameSite=Lax`, and `Secure` cookies when served over HTTPS.
- Form and API writes validate CSRF tokens; role middleware protects customer, owner, and admin routes.
- Shop photos are limited to verified JPG, PNG, or WEBP images of at most 5 MB.
- Keep production database credentials outside source control and serve the project over HTTPS.

## Verified shop information

Only enter shop details supplied or confirmed by the business owner or another reliable source. The system does not generate example businesses. Confirm shop name, address, phone, email, hours, capacity, service prices, and coordinates before approval.

## Documentation and screenshots

See [docs/README.md](docs/README.md) for the ERD description, project-documentation outline, and a page-by-page screenshot checklist.
