# system_barcode — JJ Judejush POS

Passwordless login via Gmail OTP using PHPMailer.

## Main URL (start here)

```
http://localhost/system_barcode/
```

Opens the **Sales & Inventory** login UI → OTP via Gmail → POS dashboard.

## Login flow

1. Enter staff Gmail (must exist in `pos_db.users`)
2. Receive 6-digit code by email
3. Enter code → logged in to POS dashboard

## One-time setup

1. **Gmail SMTP** (admin, once): `http://localhost/system_barcode/setup.php`
2. **Database**: import `Sales-and-inventory--main/vanilla-version/database.sql` in phpMyAdmin
3. **Staff email**: add rows in `users` table or run `add_staff_email.sql`

## Project structure

| Path | Role |
|------|------|
| `Sales-and-inventory--main/vanilla-version/login.php` | Main login UI (OTP) |
| `Sales-and-inventory--main/vanilla-version/index.php` | POS dashboard |
| `config.php` | Gmail App Password (server send only) |
| `includes/MailService.php` | PHPMailer helper |
| `index.php` (root) | Redirects to POS login |

## Notes

- Users never enter a password — OTP only
- Root `login.php` / `dashboard.php` redirect to POS (no duplicate UI)
