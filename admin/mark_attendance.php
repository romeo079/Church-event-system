<?php
include '../includes/admin_auth.php';

if(!isset($GET['id']))
{
    header("Location: view_registrations.php");
    exit();
}

$registrationId = (int)$GET['id'];

$check = mysqli_query(
    $conn,
    "SELECT *
     FROM attendance
     WHERE registration_id=$registrationId"
);

if(mysqli_num_rows($check) == 0)
{
    mysqli_query(
        $conn,
        "INSERT INTO attendance
         (registration_id,status)
         VALUES
         ($registrationId,'Present')"
    );
}

header("Location: view_registrations.php");
exit();
?>
