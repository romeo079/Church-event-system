<?php

include '../config.php';

if(
   !isset($_SESSION['user_id']) ||
   $_SESSION['role'] != 'member'
)
{
    header("Location: ../login.php");
    exit();
}

?>
