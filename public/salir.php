<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
logout_user();
header('Location: ' . base_url());
exit;
