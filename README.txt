1. Copy folder "vale" to C:\xampp\htdocs\ ; start Apache + MySQL (enable php_curl in php.ini).
2. phpMyAdmin > Import sql/vale.sql, THEN sql/upgrade.sql
3. Open http://localhost/vale/setup.php once, then delete it.
4. Edit includes/config.php: Stripe/PayPal/Google/Apple keys and BASE_URL.
5. Apple sign-in only: run "composer require firebase/php-jwt" in this folder (needs HTTPS domain).
6. Emails use PHP mail(); configure SMTP in XAMPP (sendmail.ini) or swap in PHPMailer inside includes/pay.php send_mail().
Admin: admin@vale.com / Admin@123 -> /vale/admin/index.php
