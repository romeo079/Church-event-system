<?php
include '../includes/admin_auth.php';

$events = mysqli_query(
    $conn,
    "SELECT * FROM events
     ORDER BY event_date ASC"
);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Events</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<div class="container">

<h2>Manage Events</h2>

<table border="1" width="100%">

<tr>
    <th>Title</th>
    <th>Date</th>
    <th>Venue</th>
    <th>Actions</th>
</tr>

<?php while($event = mysqli_fetch_assoc($events)) : ?>

<tr>

<td><?php echo $event['title']; ?></td>

<td><?php echo $event['event_date']; ?></td>

<td><?php echo $event['venue']; ?></td>

<td>

<a href="edit_event.php?id=<?php echo $event['id']; ?>">
Edit
</a>

|

<a href="delete_event.php?id=<?php echo $event['id']; ?>"
onclick="return confirm('Delete this event?');">

Delete

</a>

</td>

</tr>

<?php endwhile; ?>

</table>

</div>

</body>
</html>