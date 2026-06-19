<?php
//Our room availability search engine for the AJAX handler in makebooking.php
include "config.php"; //load in any variables
$DBC = mysqli_connect("127.0.0.1", DBUSER, DBPASSWORD, DBDATABASE) or die();

//do some simple validation to check both dates were sent and look like dates
$checkin = $_GET['checkin'];
$checkout = $_GET['checkout'];
$searchresult = '';

function isValidDate($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

if (isset($checkin) and isset($checkout) and isValidDate($checkin) and isValidDate($checkout)) {

    //find rooms that are NOT already booked for any date that overlaps the requested range
    //two ranges overlap when an existing booking starts before our checkout AND ends after our checkin
    $query = "SELECT roomID,roomname,roomtype,beds FROM room
    WHERE roomID NOT IN (
        SELECT roomID FROM booking
        WHERE checkin_Date < ?
        AND checkout_Date > ?
    ) ORDER BY roomname";

    $stmt = mysqli_prepare($DBC,$query);
    mysqli_stmt_bind_param($stmt,'ss', $checkout, $checkin);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rowcount = mysqli_num_rows($result);

    //makes sure we have rooms
    if ($rowcount > 0) {
        $rows=[]; //start an empty array

        //append each row in the query result to our empty array until there are no more results
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        //take the array of our 1 or more rooms and turn it into a JSON text
        $searchresult = json_encode($rows);
        //this line is crucial for the browser to understand what data is being sent
        header('Content-Type: text/json; charset=utf-8');
    } else {
        $searchresult = json_encode([]); //no rooms available, send back an empty array
        header('Content-Type: text/json; charset=utf-8');
    }
    mysqli_stmt_close($stmt);
} else {
    $searchresult = json_encode([]); //invalid dates, send back an empty array
    header('Content-Type: text/json; charset=utf-8');
}

mysqli_close($DBC); //close the connection once done

echo $searchresult;