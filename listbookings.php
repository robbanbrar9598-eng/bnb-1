<!DOCTYPE HTML>
<html><head><title>Current Bookings</title> </head>
 <body>

<?php
include "checksession.php";
checkUser();
loginStatus();

include "config.php"; //load in any variables
$DBC = mysqli_connect("127.0.0.1", DBUSER, DBPASSWORD, DBDATABASE);

//insert DB code from here onwards
//check if the connection was good
if (mysqli_connect_errno()) {
    echo "Error: Unable to connect to MySQL. ".mysqli_connect_error() ;
    exit; //stop processing the page further
}

//prepare a query and send it to the server
//joins booking to room and customer so we can show readable names instead of just IDs
$query = 'SELECT booking.bookingID, booking.checkin_Date, booking.checkout_Date,
room.roomname, customer.firstname, customer.lastname
FROM booking
INNER JOIN room ON booking.roomID = room.roomID
INNER JOIN customer ON booking.customerID = customer.customerID
ORDER BY booking.checkin_Date';

$result = mysqli_query($DBC,$query);
$rowcount = mysqli_num_rows($result);
?>
<h1>Current bookings</h1>
<h2><a href='makebooking.php'>[Make a booking]</a><a href="/bnb/">[Return to main page]</a></h2>
<table border="1">
<thead><tr><th>Booking (room, dates)</th><th>Customer</th><th>Action</th></tr></thead>
<?php

//makes sure we have bookings
if ($rowcount > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
      $id = $row['bookingID'];
      echo '<tr><td>'.$row['roomname'].', '.$row['checkin_Date'].', '.$row['checkout_Date'].'</td>';
      echo     '<td>'.$row['lastname'].', '.$row['firstname'].'</td>';
      echo     '<td><a href="viewbooking.php?id='.$id.'">[view]</a>';
      echo         '<a href="editbooking.php?id='.$id.'">[edit]</a>';
      echo         '<a href="editreview.php?id='.$id.'">[manage reviews]</a>';
      echo         '<a href="deletebooking.php?id='.$id.'">[delete]</a></td>';
      echo '</tr>'.PHP_EOL;
   }
} else echo "<tr><td colspan='3'><h2>No bookings found!</h2></td></tr>"; //suitable feedback

mysqli_free_result($result); //free any memory used by the query
mysqli_close($DBC); //close the connection once done
?>
</table>

<?php
if (isset($_POST['logout'])) logout();
?>
<form method="post">
    <input type="submit" name="logout" value="Logout">
</form>

</body>
</html>