<?php
function roleMiddleware($allowedRole) {
    if ($_SESSION['role'] !== $allowedRole) {
        header("Location: ../../public/index.php?error=unauthorized");
        exit();
    }
}