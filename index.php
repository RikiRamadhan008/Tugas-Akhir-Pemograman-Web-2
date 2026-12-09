<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

redirect(isLoggedIn() ? 'pages/dashboard.php' : 'login.php');
