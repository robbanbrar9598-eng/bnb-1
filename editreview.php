<!DOCTYPE HTML>
<html><head><title>Manage Booking Review</title> </head>
 <body>

<?php
include "checksession.php";
checkUser();
loginStatus();

include "config.php"; //load in any variables
$DBC = mysqli_connect("127.0.0.1", DBUSER, DBPASSWORD, DBDATABASE);

if (mysqli_connect_errno()) {
  echo "Error: Unable to connect to MySQL. ".mysqli_connect_error() ;
  exit; //stop processing the page further
};

//function to clean input but not validate type and content
function cleanInput($data) {
  return htmlspecialchars(stripslashes(trim($data)));
}

//retrieve the bookingid from the URL
if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $id = $_GET['id'];
    if (empty($id) or !is_numeric($id)) {
        echo "<h2>Invalid booking ID</h2>"; //simple error feedback
        exit;
    }
}

//the data was sent using a form therefore we use the $_POST instead of $_GET
//check if we are saving data first by checking if the submit button exists in the array
if (isset($_POST['submit']) and !empty($_POST['submit']) and ($_POST['submit'] == 'Update')) {

    $error = 0; //clear our error flag
    $msg = 'Error: ';

//bookingID (sent via a form it is a string not a number so we try a type conversion!)
    if (isset($_POST['id']) and !empty($_POST['id']) and is_integer(intval($_POST['id']))) {
       $id = cleanInput($_POST['id']);
    } else {
       $error++; //bump the error flag
       $msg .= 'Invalid booking ID '; //append error message
       $id = 0;
    }
//review
       $roomview = cleanInput($_POST['roomview']);

//before saving, re-check server-side that checkout date has actually passed
//this stops anyone from bypassing the rule by posting the form directly
    $query = 'SELECT checkout_Date FROM booking WHERE bookingID=?';
    $stmt = mysqli_prepare($DBC,$query);
    mysqli_stmt_bind_param($stmt,'i', $id);
    mysqli_stmt_execute($stmt);
    $checkresult = mysqli_stmt_get_result($stmt);
    $checkrow = mysqli_fetch_assoc($checkresult);
    mysqli_stmt_close($stmt);

    $today = new DateTime('today');
    $checkoutdate = new DateTime($checkrow['checkout_Date']);

    if ($checkoutdate >= $today) {
        $error++;
        $msg .= "Review cannot be added until after the stay has taken place. ";
    }

//save the review if the error flag is still clear and booking id is > 0
    if ($error == 0 and $id > 0) {
        $query = "UPDATE booking SET roomview=? WHERE bookingID=?";
        $stmt = mysqli_prepare($DBC,$query); //prepare the query
        mysqli_stmt_bind_param($stmt,'si', $roomview, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo "<h2>Review updated.</h2>";
    } else {
      echo "<h2>$msg</h2>".PHP_EOL;
    }
}

//locate the booking to edit by using the bookingID
//also join to room and customer so the admin can see who and what the review is for
$query = 'SELECT booking.bookingID,booking.checkout_Date,booking.roomview,
room.roomname, customer.firstname, customer.lastname
FROM booking
INNER JOIN room ON booking.roomID = room.roomID
INNER JOIN customer ON booking.customerID = customer.customerID
WHERE booking.bookingID=?';

$stmt = mysqli_prepare($DBC,$query);
mysqli_stmt_bind_param($stmt,'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rowcount = mysqli_num_rows($result);

if ($rowcount > 0) {
  $row = mysqli_fetch_assoc($result);

  $today = new DateTime('today');
  $checkoutdate = new DateTime($row['checkout_Date']);
  $stayover = ($checkoutdate < $today); //true once the checkout date is in the past
?>
<h1>Manage booking review</h1>
<h2><a href='listbookings.php'>[Return to the Bookings listing]</a><a href='/bnb/'>[Return to the main page]</a></h2>

<fieldset><legend>Booking #<?php echo $id; ?></legend><dl>
  <dt>Room:</dt><dd><?php echo $row['roomname']; ?></dd>
  <dt>Customer:</dt><dd><?php echo $row['firstname'].' '.$row['lastname']; ?></dd>
  <dt>Checkout date:</dt><dd><?php echo $row['checkout_Date']; ?></dd>
</dl></fieldset>

<?php if ($stayover) { ?>

  <form method="POST" action="editreview.php">
    <input type="hidden" name="id" value="<?php echo $id;?>">
    <p>
      <label for="roomview">Review: </label>
      <br>
      <textarea id="roomview" name="roomview" rows="5" cols="50"><?php echo $row['roomview']; ?></textarea>
    </p>
     <input type="submit" name="submit" value="Update">
     <a href="listbookings.php">[Cancel]</a>
   </form>

<?php } else { ?>

  <h3>This stay hasn't happened yet.</h3>
  <p>A review can only be added once the checkout date (<?php echo $row['checkout_Date']; ?>) has passed.</p>

<?php } ?>

<?php
} else {
  echo "<h2>Booking not found with that ID</h2>"; //simple error feedback
}
mysqli_close($DBC); //close the connection once done
?>
</body>
</html>