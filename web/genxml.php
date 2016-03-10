<?php  
  session_start();
  if (!isset($_SESSION['logged_in']))  {
    header('Location: login.php?login=access_denied' );
    die();
  }
  if (!isset($_COOKIE['LastActivity'])) {
    setcookie("LastActivity", "LastActivity", time()-3600, "/");
    header('Location: main.php');
    die();
  } else {
    $username = $_SESSION['username'];
    $user_tz = $_SESSION['timezone'];
    $tzoffset = $_SESSION['tzoffset'];

    # Include required MySQL configuration file and functions
    require_once('includes/config.inc.php');
    require_once('includes/functions.inc.php');

    # Reset the session cookie
    reset_cookie_expiry();

    # Connect to database
    $mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

    # Check connection
    if (mysqli_connect_errno()) {
      printf("Unable to connect to database: %s",
      mysqli_connect_error());
      exit();
    }

    # Read in the date range from the query
    $start_date = $_GET["start"] . " 00:00";
    $end_date = $_GET["end"] . " 23:59";

    # We assume the user is entering dates in LOCAL timezone - the DB is in UTC so we need to convert
    $startdate_l = new DateTime($start_date, new DateTimeZone($user_tz));
    $startdate_z = $startdate_l->setTimezone(new DateTimeZone('GMT'));
    $start_date = $startdate_z->format('Y-m-d H:i:s');

    $enddate_l = new DateTime($end_date, new DateTimeZone($user_tz));
    $enddate_z = $enddate_l->setTimezone(new DateTimeZone('GMT'));
    $end_date = $enddate_z->format('Y-m-d H:i:s');

    # Set temporary date holder variables for use by the genkml.php script
    $_SESSION['kmlstart'] = $start_date;
    $_SESSION['kmlend'] = $end_date;

    // Find the current user's devices
    $sql = "SELECT userid FROM siteusers WHERE username = '$username'";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $userid = $row['userid'];
    }

    # Find out if the user has any valid SPOT devices
    $sql = "SELECT * FROM spotusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hasspot = $result->num_rows;

    # Find out if the user has any HFRC devices
    $sql = "SELECT * FROM hfrcusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hashfrc = $result->num_rows;

    $esnlist = array();
    if($hasspot >= 1) {
      $sql = "SELECT esn FROM spotusers WHERE userid = '$userid' AND verified = '1'";
      $result = $mysqli->query($sql);
      while($row = mysqli_fetch_array($result)) {
        $esn = $row['esn'];
        $esnlist[] = $esn;  // Push the ESN into the array
      }
    }

    $selcallist = array();
    if($hashfrc >= 1) {
      $sql = "SELECT selcal FROM hfrcusers WHERE userid = '$userid'";
      $result = $mysqli->query($sql);
      while($row = mysqli_fetch_array($result)) {
        $selcal = $row['selcal'];
        $selcallist[] = $selcal;
      }
    }

    // Start XML file, create parent node
    $dom = new DOMDocument("1.0");
    $node = $dom->createElement("markers");
    $parnode = $dom->appendChild($node); 

    header("Content-type: text/xml"); 

    # Loop through each SPOT device and build the query fragment
    $spotquery = "";
    $spotcount = 0;
    foreach($esnlist as $esn) {
      $spotquery = $spotquery . "(SELECT timestamp,lon,lat,type,message,\"spot\" as device FROM spotdata WHERE mid='$esn' AND timestamp >= '$start_date' AND timestamp < '$end_date')";
      $spotcount++;
      # If there is another SPOT device OR any HFRC devices, apply a UNION to the query
      if($spotcount < $hasspot || $hashfrc >=1) {
        $spotquery = $spotquery . " UNION ";
      }
    }

    # Loop through each HFRC device and build the query fragment
    $hfrcquery = "";
    $hfrccount = 0;
    foreach($selcallist as $selcal) {
#      $hfrcquery = $hfrcquery . "(SELECT timestamp,lon,lat,\"\" as type,\"\" as message,\"hfrc\" as device FROM hfrcdata WHERE selcal='$selcal' AND timestamp >= '$start_date' AND timestamp < '$end_date')";
      $hfrcquery = $hfrcquery . "(SELECT timestamp,lon,lat,\"\" as type,CONCAT(`base`,' Base, Ch',`channel`) as message,\"hfrc\" as device FROM hfrcdata WHERE selcal='$selcal' AND timestamp >= '$start_date' AND timestamp < '$end_date')";
      $hfrccount++;
      # If there is another HFRC device apply a UNION
      if($hfrccount < $hashfrc) {
        $hfrcquery = $hfrcquery . " UNION ";
      }
    }

    # Construct the final query by appending the fragments built for each device
    $query = $spotquery . $hfrcquery . " ORDER BY timestamp DESC";

    $result = $mysqli->query($query);
    if (!$result) { die; }
    while($row = mysqli_fetch_array($result)) {

      // Convert the DB GMT timestamp back into the user's local
      $timestamp_db = $row['timestamp'];
      $timestamp_z = new DateTime($timestamp_db, new DateTimeZone('GMT'));
      $timestamp_l = $timestamp_z->setTimezone(new DateTimeZone($user_tz));
      $timestamp = $timestamp_l->format('Y-m-d H:i:s');
      $timestamp = $timestamp.' '.$tzoffset;

      // ADD TO XML DOCUMENT NODE  
      $node = $dom->createElement("marker");  
      $newnode = $parnode->appendChild($node);   
      $newnode->setAttribute("timestamp",$timestamp);
      $newnode->setAttribute("lng", $row['lon']);  
      $newnode->setAttribute("lat", $row['lat']);  
      $newnode->setAttribute("msgtype", $row['type']);  
      $newnode->setAttribute("message", $row['message']);
      $newnode->setAttribute("category", $row['device']);
    } 

    echo $dom->saveXML();

  }
?>

