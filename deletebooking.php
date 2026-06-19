<!DOCTYPE HTML>
<html><head><title>Delete Booking</title> </head>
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

//function to clean input but not validate type and content
function cleanInput($data) {
  return htmlspecialchars(stripslashes(trim($data)));
}

//retrieve the bookingid from the URL
if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $id = $_GET['id'];
    if (empty($id) or !is_numeric($id)) {
        echo "<h2>Invalid Booking ID</h2>"; //simple error feedback
        exit;
    }
}

//the data was sent using a form therefore we use the $_POST instead of $_GET
//check if we are deleting data first by checking if the submit button exists in the array
if (isset($_POST['submit']) and !empty($_POST['submit']) and ($_POST['submit'] == 'Delete')) {
    $error = 0; //clear our error flag
    $msg = 'Error: ';

//bookingID (sent via a form it is a string not a number so we try a type conversion!)
    if (isset($_POST['id']) and !empty($_POST['id']) and is_integer(intval($_POST['id']))) {
       $id = cleanInput($_POST['id']);
    } else {
       $error++; //bump the error flag
       $msg .= 'Invalid Booking ID '; //append error message
       $id = 0;
    }

//delete the booking if the error flag is still clear and booking id is > 0
    if ($error == 0 and $id > 0) {
        $query = "DELETE FROM booking WHERE bookingID=?";
        $stmt = mysqli_prepare($DBC,$query); //prepare the query
        mysqli_stmt_bind_param($stmt,'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo "<h2>Booking cancelled.</h2>";

    } else {
      echo "<h2>$msg</h2>".PHP_EOL;
    }

}

//prepare a query and send it to the server
//joins booking to room and customer so the preview shows readable names not just IDs
$query = "SELECT booking.bookingID, booking.checkin_Date, booking.checkout_Date,
booking.contactNumber, booking.bookingExtra, booking.roomview,
room.roomname, customer.firstname, customer.lastname
FROM booking
INNER JOIN room ON booking.roomID = room.roomID
INNER JOIN customer ON booking.customerID = customer.customerID
WHERE booking.bookingID=?";

$stmt = mysqli_prepare($DBC,$query);
mysqli_stmt_bind_param($stmt,'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rowcount = mysqli_num_rows($result);
?>
<h1>Booking details preview before cancellation</h1>
<h2><a href='listbookings.php'>[Return to the Bookings listing]</a><a href='/bnb/'>[Return to the main page]</a></h2>
<?php

//makes sure we have the booking
if ($rowcount > 0) {
   echo "<fieldset><legend>Booking detail #$id</legend><dl>";
   $row = mysqli_fetch_assoc($result);
   echo "<dt>Room:</dt><dd>".$row['roomname']."</dd>".PHP_EOL;
   echo "<dt>Customer:</dt><dd>".$row['firstname'].' '.$row['lastname']."</dd>".PHP_EOL;
   echo "<dt>Checkin date:</dt><dd>".$row['checkin_Date']."</dd>".PHP_EOL;
   echo "<dt>Checkout date:</dt><dd>".$row['checkout_Date']."</dd>".PHP_EOL;
   echo "<dt>Contact number:</dt><dd>".$row['contactNumber']."</dd>".PHP_EOL;
   echo "<dt>Booking extras:</dt><dd>".$row['bookingExtra']."</dd>".PHP_EOL;
   echo "<dt>Review:</dt><dd>".($row['roomview'] ? $row['roomview'] : '<em>No review yet</em>')."</dd>".PHP_EOL;
   echo '</dl></fieldset>'.PHP_EOL;
   ?><form method="POST" action="deletebooking.php">
     <h2>Are you sure you want to cancel this booking?</h2>
     <input type="hidden" name="id" value="<?php echo $id; ?>">
     <input type="submit" name="submit" value="Delete">
     <a href="listbookings.php">[Cancel]</a>
     </form>
<?php
} else echo "<h2>No booking found, possibly already cancelled!</h2>"; //suitable feedback

mysqli_stmt_close($stmt); //free the statement
mysqli_close($DBC); //close the connection once done
?>
</body>
</html>