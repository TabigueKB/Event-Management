# Events Registration System — Setup Guide (XAMPP + VS Code)

Built for: Skills Test [October 29, 2024] (for WEB/MOBILE)

## 1. Rename the project folder
Per the test's instructions, rename this folder from `events_registration_system` to
your **family name** (e.g. `DelaCruz`) before submitting.

## 2. Install / open XAMPP
1. Open the **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.

## 3. Place the project in htdocs
Copy the (renamed) project folder into your XAMPP `htdocs` directory:
- Windows: `C:\xampp\htdocs\`
- macOS: `/Applications/XAMPP/htdocs/`

## 4. Create the database
1. Go to `http://localhost/phpmyadmin` in your browser.
2. Click **Import** → choose `database.sql` from this project → click **Go**.
   - This creates the `events_registration_db` database with the
     `events`, `participants`, and `registration` tables (plus a bit of sample data).

## 5. Open the project in VS Code
1. Launch VS Code → File → Open Folder → select your renamed project folder.
2. (Optional but recommended) Install the **PHP Intelephense** extension for
   better autocomplete, and **PHP Debug** if you want to step through code.

## 6. Run the app
Open your browser and go to:
```
http://localhost/YourFamilyName/
```
(replace `YourFamilyName` with whatever you renamed the folder to)

You'll land on the **login page**.

### Default Local Admin login
- Username: `admin`
- Password: `admin123`

You can change these in `login.php` (look for `$LOCAL_ADMIN_USER` / `$LOCAL_ADMIN_PASS`).

## 7. Project structure
```
├── config.php          → DB connection (host/user/pass/dbname)
├── database.sql         → Import this into phpMyAdmin first
├── auth_check.php       → Blocks access unless logged in
├── login.php / logout.php
├── header.php / footer.php → Shared navbar/layout
├── index.php             → Dashboard
├── events.php            → Events Management UI (add/search-update/search-delete/view)
├── participants.php      → Participants Management UI (add/search-update/search-delete/view)
├── registration.php      → Participant Registration UI (register + auto fee calc + transaction list)
├── monitoring.php        → Registration Monitoring UI (filter by event + count/sum/discount aggregates)
└── assets/style.css      → Navy blue theme
```

## 8. How each module maps to the test's requirements

**Events Management UI** (`events.php`) — Add / Search-Update / Search-Delete / View events.

**Participants Management UI** (`participants.php`) — Add / Search-Update / Search-Delete / View
participants, each linked to an Event via a dropdown (evCode FK).

**Participant Registration UI** (`registration.php`) — Select a participant (their event is
implied by their record), pick a date and payment mode. The registration fee is
auto-computed as `evRFee - partDRate` and shown live before submitting. The
transactions table below the form is sorted **latest to oldest**.

**Events Registration Monitoring UI** (`monitoring.php`) — Filter registrations by
**Event's Name**. Results show Event's Name, Participant's Full Name, Registration Date,
and Registration Fee Paid. Below the table:
- **count()** → number of matching records
- **sum()** → total registration fees paid
- **(count × evRFee) − sum** → total amount of discounts given

## 9. Notes
- All database queries use **prepared statements** (mysqli) to prevent SQL injection.
- Foreign keys use `ON DELETE CASCADE`, so deleting an Event removes its Participants
  and Registrations, and deleting a Participant removes their Registrations.
- If you get a "Connection failed" error, double check XAMPP's MySQL is running and
  that `database.sql` was imported successfully.
