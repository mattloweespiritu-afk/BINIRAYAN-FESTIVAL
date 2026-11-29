<?php
// Visiting http://localhost/binirayan/php/admin/ goes to the dashboard
// (auth.php inside dashboard.php sends logged-out users to login.php).
header('Location: dashboard.php');
exit;
