<!DOCTYPE HTML>
<html><head><title>Edit a booking</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/themes/base/jquery-ui.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui/1.13.2/jquery-ui.min.js"></script>
</head>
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
//roomID
       $roomID = cleanInput($_POST['roomID']);
//dates
       $checkin = $_POST['checkindate'];
       $checkout = $_POST['checkoutdate'];
//contact number
       $contact = cleanInput($_POST['contactnumber']);
//extras
       $extras = cleanInput($_POST['extras']);

    $in = new DateTime($checkin);
    $out = new DateTime($checkout);

    if ($in >= $out) {
        $error++;
        $msg .= "Checkout date cannot be earlier or equal to checkin date. ";
    }

    if (empty($roomID) or !is_numeric($roomID)) {
        $error++;
        $msg .= "Please select a room. ";
    }

//save the booking data if the error flag is still clear and booking id is > 0
    if ($error == 0 and $id > 0) {
        $query = "UPDATE booking SET roomID=?,checkin_Date=?,checkout_Date=?,contactNumber=?,bookingExtra=? WHERE bookingID=?";
        $stmt = mysqli_prepare($DBC,$query); //prepare the query
        mysqli_stmt_bind_param($stmt,'sssssi', $roomID, $checkin, $checkout, $contact, $extras, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo "<h2>Booking details updated.</h2>";
    } else {
      echo "<h2>$msg</h2>".PHP_EOL;
    }
}
//locate the booking to edit by using the bookingID
$query = 'SELECT bookingID,roomID,checkin_Date,checkout_Date,contactNumber,bookingExtra FROM booking WHERE bookingID=?';
$stmt = mysqli_prepare($DBC,$query);
mysqli_stmt_bind_param($stmt,'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rowcount = mysqli_num_rows($result);

if ($rowcount > 0) {
  $row = mysqli_fetch_assoc($result);

  //pull the room list for the dropdown
  $roomquery = 'SELECT roomID, roomname, roomtype, beds FROM room ORDER BY roomname';
  $roomresult = mysqli_query($DBC,$roomquery);
?>
<h1>Booking Details Update</h1>
<h2><a href='listbookings.php'>[Return to the Bookings listing]</a><a href='/bnb/'>[Return to the main page]</a></h2>

<form method="POST" action="editbooking.php">
  <input type="hidden" name="id" value="<?php echo $id;?>">

  <p>
    <label for="roomID">Room (name,type,beds): </label>
    <select id="roomID" name="roomID" required>
      <?php
      while ($r = mysqli_fetch_assoc($roomresult)) {
          $selected = ($r['roomID'] == $row['roomID']) ? 'selected' : '';
          echo '<option value="'.$r['roomID'].'" '.$selected.'>'.$r['roomname'].', '.$r['roomtype'].', '.$r['beds'].'</option>'.PHP_EOL;
      }
      mysqli_free_result($roomresult);
      ?>
    </select>
  </p>

  <p>
    <label for="checkindate">Checkin date: </label>
    <input type="text" id="checkindate" name="checkindate" required value="<?php echo $row['checkin_Date']; ?>">
  </p>

  <p>
    <label for="checkoutdate">Checkout date: </label>
    <input type="text" id="checkoutdate" name="checkoutdate" required value="<?php echo $row['checkout_Date']; ?>">
  </p>

  <p>
    <label for="contactnumber">Contact number: </label>
    <input type="text" id="contactnumber" name="contactnumber" maxlength="20" required value="<?php echo $row['contactNumber']; ?>">
  </p>

  <p>
    <label for="extras">Booking extras: </label>
    <br>
    <textarea id="extras" name="extras"><?php echo $row['bookingExtra']; ?></textarea>
  </p>

   <input type="submit" name="submit" value="Update">
   <a href="listbookings.php">[Cancel]</a>
 </form>

<script>
  $("#checkindate").datepicker({ numberOfMonths: 1, dateFormat: "yy-mm-dd" });
  $("#checkoutdate").datepicker({ numberOfMonths: 1, dateFormat: "yy-mm-dd" });
</script>

<?php
} else {
  echo "<h2>Booking not found with that ID</h2>"; //simple error feedback
}
mysqli_close($DBC); //close the connection once done
?>
</body>
</html>