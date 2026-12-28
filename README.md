# Barq Express

Barq Express is a wallet and small loan website built with PHP and MySQL. It is a study project.

## Features

- Sign up with email OTP, ID pictures and a personal photo
- Admin approves or rejects new users
- Account number, QR code and money transfer
- Deposit through agents, withdrawal by cash or bank
- Bill payment and mobile top-up (demo only)
- Interest-free loans with a limit set by the admin
- Receipts, transaction history and email alerts

## Setup (XAMPP)

1. Copy the project to `C:\xampp\htdocs\BarqExpress`.
2. Start Apache and MySQL.
3. Import `database.sql`, then `upgrade.sql`, `upgrade2.sql`, `upgrade3.sql` and `upgrade4.sql`, in this order.
4. Copy `includes/config_mail.example.php` to `includes/config_mail.php` and add your Gmail and App Password.
5. Create an admin: `C:\xampp\php\php.exe make_admin.php admin@barqexpress.com YourPassword`
6. Open `http://localhost/BarqExpress/`

## Note

This project is for learning and demonstration. It is not ready for real money or real ID documents.

## Author

Ahmed Mohsen
