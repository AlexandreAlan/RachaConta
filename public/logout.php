<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
if (ehPost()) {
    $_SESSION = [];
    session_regenerate_id(true);
}
redirecionar('/login.php');
