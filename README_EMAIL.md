Email verification setup
------------------------

1) Install PHPMailer (recommended)

   From the project root run:

   composer require phpmailer/phpmailer

   This will create `vendor/autoload.php` which `includes/mail.php` will use.

2) Configure SMTP credentials

   Edit `includes/config.php` and set `SMTP_USER` to your sending email address and `SMTP_PASS` to the app password.
   The project already sets `SMTP_HOST` to `smtp.gmail.com` and `SMTP_PORT` to `587` by default.

   Example (already included in config):
   - SMTP_USER: mahianika721@gmail.com
   - SMTP_PASS: dqek xzlv hval gykm

3) Add verification columns to your database

   Run the SQL migration file `tools/add_verification_columns.sql` against your `caregiver_db`:

   mysql -u root -p caregiver_db < tools/add_verification_columns.sql

4) Test registration

   - Register a new user and check the email inbox for the verification link.
   - If PHPMailer is not installed, the code falls back to `mail()`.
