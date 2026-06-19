<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Make a Booking</title>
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
    echo "Error: Unable to connect to MySQL. ".mysqli_connect_error();
    exit; //stop processing the page further
}

//function to clean input but not validate type and content
function cleanInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

//on submit check if empty or not string and is submitted by POST
if (isset($_POST['submit']) and !empty($_POST['submit']) and ($_POST['submit'] == 'Add')) {

    $roomID = cleanInput($_POST['roomID']);
    $checkin = $_POST['checkindate'];
    $checkout = $_POST['checkoutdate'];
    $contact = cleanInput($_POST['contactnumber']);
    $extras = cleanInput($_POST['extras']);

    $error = 0;
    $msg = "Error: ";

    //the customer is the one currently logged in - taken from the session, not the form
    $customerID = $_SESSION['userid'];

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

    if ($error == 0) {
        $query = "INSERT INTO booking (customerID, roomID, checkin_Date, checkout_Date, contactNumber, bookingExtra)
        VALUES (?,?,?,?,?,?)";

        $stmt = mysqli_prepare($DBC, $query);
        mysqli_stmt_bind_param($stmt, 'iissss', $customerID, $roomID, $checkin, $checkout, $contact, $extras);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo "<h5>Booking added successfully.</h5>";
    } else {
        echo "<h5>$msg</h5>" . PHP_EOL;
    }
}

mysqli_close($DBC); //close the connection once done - the room dropdown is now loaded via AJAX instead
?>

<h1>Make a booking</h1>
<h2>
  <a href="listbookings.php">[Return to the Bookings listing]</a>
  <a href="/bnb/">[Return to the main page]</a>
</h2>

<form method="POST" action="makebooking.php">

  <p>
    <label for="checkindate">Checkin date:</label>
    <input type="text" id="checkindate" name="checkindate" required>
  </p>

  <p>
    <label for="checkoutdate">Checkout date:</label>
    <input type="text" id="checkoutdate" name="checkoutdate" required>
  </p>

  <p>
    <label for="roomID">Room (name,type,beds):</label>
    <select id="roomID" name="roomID" required>
      <option value="">Pick checkin and checkout dates first</option>
    </select>
  </p>

  <p>
    <label for="contactnumber">Contact number:</label>
    <input type="text" id="contactnumber" name="contactnumber" placeholder="(xxx) xxx xxxx" maxlength="20" required>
  </p>

  <p>
    <label for="extras">Booking extras:</label>
    <br>
    <textarea id="extras" name="extras" placeholder="Anything extra"></textarea>
  </p>

  <p>
    <input type="submit" name="submit" value="Add">
    <a href="listbookings.php">[Cancel]</a>
  </p>

</form>

<script>
//this function asks roomsearch.php which rooms are free for the dates currently picked
//and rebuilds the dropdown list each time it gets a response
function searchAvailableRooms() {
  var checkin = $("#checkindate").val();
  var checkout = $("#checkoutdate").val();

  //don't search until both dates have actually been picked
  if (checkin.length == 0 || checkout.length == 0) {
    return;
  }

  $.ajax({
    type: "GET",
    url: "roomsearch.php",
    data: { checkin: checkin, checkout: checkout },
    dataType: "json",
    success: function(rooms) {
      var dropdown = $("#roomID");
      dropdown.empty(); //clear any previously listed rooms

      if (rooms.length == 0) {
        dropdown.append('<option value="">No rooms available for these dates</option>');
      } else {
        dropdown.append('<option value="">Select a room</option>');
        for (var i = 0; i < rooms.length; i++) {
          var text = rooms[i].roomname + ', ' + rooms[i].roomtype + ', ' + rooms[i].beds;
          dropdown.append('<option value="' + rooms[i].roomID + '">' + text + '</option>');
        }
      }
    }
  });
}

$("#checkindate").datepicker({
  numberOfMonths: 1,
  dateFormat: "yy-mm-dd",
  onSelect: function() {
    searchAvailableRooms();
  }
});

$("#checkoutdate").datepicker({
  numberOfMonths: 1,
  dateFormat: "yy-mm-dd",
  onSelect: function() {
    searchAvailableRooms();
  }
});
</script>

</body>
</html>