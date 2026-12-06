
<?php
session_start();

// Remove Sub-Admin session information
unset(
    $_SESSION["sub_admin_id"],
    $_SESSION["sub_admin_name"],
    $_SESSION["sub_admin_type"]
);

// Generate a new session ID
session_regenerate_id(true);

// Redirect to Sub-Admin login
header("Location: login.php");
exit();
