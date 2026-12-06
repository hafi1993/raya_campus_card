
<?php
session_start();

unset(
    $_SESSION["librarian_user_id"],
    $_SESSION["librarian_name"]
);

session_regenerate_id(true);

header("Location: login.php");
exit();
?>
