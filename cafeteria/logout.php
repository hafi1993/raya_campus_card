
<?php
session_start();

unset(
    $_SESSION["cafeteria_user_id"],
    $_SESSION["cafeteria_name"]
);

session_regenerate_id(true);

header("Location: login.php");
exit;
