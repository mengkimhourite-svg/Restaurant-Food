<?php
    require_once "../middleware/auth.php";
    is_client_logged_in();

?>

<!DOCTYPE html>
<?php session_start(); ?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client</title>
</head>
<body>
    <h1>
        <storng>Welcome to Client</storng>
        <?= isset($_SESSION['username']) ? $_SESSION['username'] : ''; ?>
    </h1>
    
    <a href="../auth/logout.php">Logout</a>

</body>
</html>