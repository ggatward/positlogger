<?php  

// REF: https://developers.google.com/kml/articles/phpmysqlkml#outputkml

  session_start();
  if (!isset($_SESSION['logged_in']))  {
    header('Location: login.php?login=access_denied' );
    die();
  }
  if (!isset($_COOKIE['LastActivity'])) {
    // last request was more than cookie expiry value - reset and return to main.php to throw the error
    setcookie("LastActivity", "LastActivity", time()-3600, "/");
    header('Location: main.php');
    die();
  } else {
    $username = $_SESSION['username'];
    $user_tz = $_SESSION['timezone'];
    $tzoffset = $_SESSION['tzoffset'];

    # Include required MySQL configuration file and functions
    require_once('includes/config.inc.php');

    # Reset the session cookie (doesn't work calling the included function for some reason!
    setcookie("LastActivity", "LastActivity", time()+86400, "/");

    # Connect to database
    $mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

    # Check connection
    if (mysqli_connect_errno()) {
      printf("Unable to connect to database: %s",
      mysqli_connect_error());
      exit();
    }

    # Read in the date range from the query
    $start_date = $_SESSION['kmlstart'];
    $end_date = $_SESSION['kmlend'];

    // Find the current user's devices
    $sql = "SELECT userid FROM siteusers WHERE username = '$username'";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $userid = $row['userid'];
    }

    # Find out if the user has any SPOT devices
    $sql = "SELECT * FROM spotusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hasspot = $result->num_rows;

    # Find out if the user has any HFRC devices
    $sql = "SELECT * FROM hfrcusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hashfrc = $result->num_rows;

    $esnlist = array();
    if($hasspot >= 1) {
      $sql = "SELECT esn FROM spotusers WHERE userid = '$userid'";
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
    $dom = new DOMDocument('1.0', 'UTF-8');
    $node = $dom->createElementNS('http://earth.google.com/kml/2.1', 'kml');
    $parNode = $dom->appendChild($node);

    // Creates a KML Document element and append it to the KML element.
    $dnode = $dom->createElement('Document');
    $docNode = $parNode->appendChild($dnode);

    // Creates the two Style elements, append the elements to the Document element.
    //  SPOT
    $spotStyleNode = $dom->createElement('Style');
    $spotStyleNode->setAttribute('id', 'spotStyle');
    $spotIconstyleNode = $dom->createElement('IconStyle');
    $spotIconstyleNode->setAttribute('id', 'spotIcon');
    $spotIconNode = $dom->createElement('Icon');
    $spotHref = $dom->createElement('href', 'http://positlogger.net/mapIcons/spot.png');
    $spotIconNode->appendChild($spotHref);
    $spotIconstyleNode->appendChild($spotIconNode);
    $spotStyleNode->appendChild($spotIconstyleNode);
    $docNode->appendChild($spotStyleNode);

    //  HFRC
    $hfrcStyleNode = $dom->createElement('Style');
    $hfrcStyleNode->setAttribute('id', 'hfrcStyle');
    $hfrcIconstyleNode = $dom->createElement('IconStyle');
    $hfrcIconstyleNode->setAttribute('id', 'hfrcIcon');
    $hfrcIconNode = $dom->createElement('Icon');
    $hfrcHref = $dom->createElement('href', 'http://positlogger.net/mapIcons/hfrc.png');
    $hfrcIconNode->appendChild($hfrcHref);
    $hfrcIconstyleNode->appendChild($hfrcIconNode);
    $hfrcStyleNode->appendChild($hfrcIconstyleNode);
    $docNode->appendChild($hfrcStyleNode);

    #########################################################################
    # SPOT
    #
    # Loop through each SPOT device and build the query fragment
    $spotquery = "";
    $spotcount = 0;
    foreach($esnlist as $esn) {
      $spotquery = $spotquery . "(SELECT timestamp,lon,lat,type,message,\"spot\" as device FROM spotdata WHERE mid='$esn' AND timestamp >= '$start_date' AND timestamp < '$end_date')";
      $spotcount++;
      # If there is another SPOT device OR any HFRC devices, apply a UNION to the query
      if($spotcount < $hasspot) {
        $spotquery = $spotquery . " UNION ";
      }
    }

    # Construct the final query by appending the fragments built for each device
    $query = $spotquery . " ORDER BY timestamp DESC";

    $result = $mysqli->query($query);
    if (!$result) { die('Invalid query: ' . mysqli_error()); }

    if($spotcount >= "1") {
      // Create a <Folder> element
      $node = $dom->createElement("Folder");
      // Create a <title></title> 
      $folderTitleNode = $dom->createElement('name', 'SPOT');
      $ftn = $node->appendChild($folderTitleNode);
      // Create a <description></description>
      $folderDescNode = $dom->createElement('description', 'SPOT Posits');
      $fdn = $node->appendChild($folderDescNode);
      // Append <Folder> to <Document>
      $folderNode = $docNode->appendChild($node);     


      // Loop through the retrieved data and build the KML file
      $id = 1;
      while($row = mysqli_fetch_array($result)) {

        // Convert the DB GMT timestamp back into the user's local
        $timestamp_db = $row['timestamp'];
        $timestamp_z = new DateTime($timestamp_db, new DateTimeZone('GMT'));
        $timestamp_l = $timestamp_z->setTimezone(new DateTimeZone($user_tz));
        $timestamp = $timestamp_l->format('Y-m-d H:i:s');
        $timestamp = $timestamp.' '.$tzoffset;

        // Create <Placemark> element. We DON'T append it to <Folder> until we've created all child tags
        $placemarkNode = $dom->createElement("Placemark");  
  
        $placeNode = $docNode->appendChild($placemarkNode);
        $placeNode->setAttribute('id', 'spot' . $id);
  
        // Create the Timestamp element
        $timeNode = $dom->createElement('TimeStamp', $timestamp);
        $placeNode->appendChild($timeNode);
  
        // Format the description element
        $descr = $row['type'] . "<br>" . $timestamp . "<br>" . $row['message'];
        $descNode = $dom->createElement('description', $descr);
        $placeNode->appendChild($descNode);
    
        # Link this KML element with the appropriate style icons
        $styleUrl = $dom->createElement('styleUrl', '#' . $row['device'] . 'Style');
        $placeNode->appendChild($styleUrl);
  
        // Creates a Point element.
        $pointNode = $dom->createElement('Point');
        $placeNode->appendChild($pointNode);
  
        // Creates a coordinates element and gives it the value of the lon and lat columns 
        $coorStr = $row['lon'] . ','  . $row['lat'];
        $coorNode = $dom->createElement('coordinates', $coorStr);
        $pointNode->appendChild($coorNode);
  
        // Finally append the whole <Placemark> element to <Folder>
        $folderNode->appendChild($placemarkNode);     
        $id++;
      } 
    }

    #########################################################################
    # HFRC
    #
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
    $query = $hfrcquery . " ORDER BY timestamp DESC";

    $result = $mysqli->query($query);
    if (!$result) { die('Invalid query: ' . mysqli_error()); }

    // Create a <Folder> element
    if($hfrccount >= "1") {
      // Create a <Folder> element
      $node = $dom->createElement("Folder");
      // Create a <title></title> 
      $folderTitleNode = $dom->createElement('name', 'HF Radio Club');
      $ftn = $node->appendChild($folderTitleNode);
      // Create a <description></description>
      $folderDescNode = $dom->createElement('description', 'HFRC Posits');
      $fdn = $node->appendChild($folderDescNode);
      // Append <Folder> to <Document>
      $folderNode = $docNode->appendChild($node);

      // Loop through the retrieved data and build the KML file
      $id = 1;
      while($row = mysqli_fetch_array($result)) {

        // Convert the DB GMT timestamp back into the user's local
        $timestamp_db = $row['timestamp'];
        $timestamp_z = new DateTime($timestamp_db, new DateTimeZone('GMT'));
        $timestamp_l = $timestamp_z->setTimezone(new DateTimeZone($user_tz));
        $timestamp = $timestamp_l->format('Y-m-d H:i:s');
        $timestamp = $timestamp.' '.$tzoffset;
  
        // Create <Placemark> element. We DON'T append it to <Folder> until we've created all child tags
        $placemarkNode = $dom->createElement("Placemark");

        $placeNode = $docNode->appendChild($placemarkNode);
        $placeNode->setAttribute('id', 'hfrc' . $id);
  
        // Create the Timestamp element
        $timeNode = $dom->createElement('TimeStamp', $timestamp);
        $placeNode->appendChild($timeNode);
  
        // Format the description element
        $descr = $row['category'] . $row['type'] . "<br>" . $timestamp . "<br>" . $row['message'];
        $descNode = $dom->createElement('description', $descr);
        $placeNode->appendChild($descNode);
  
        # Link this KML element with the appropriate style icons
        $styleUrl = $dom->createElement('styleUrl', '#' . $row['device'] . 'Style');
        $placeNode->appendChild($styleUrl);
  
        // Creates a Point element.
        $pointNode = $dom->createElement('Point');
        $placeNode->appendChild($pointNode);
  
        // Creates a coordinates element and gives it the value of the lon and lat columns 
        $coorStr = $row['lon'] . ','  . $row['lat'];
        $coorNode = $dom->createElement('coordinates', $coorStr);
        $pointNode->appendChild($coorNode);
  
        // Finally append the whole <Placemark> element to <Folder>
        $folderNode->appendChild($placemarkNode);     
        $id++;
      }
    }

    # Close out any remaining tags and save the XML.
    $kmlOutput = $dom->saveXML();
    header('Content-type: application/vnd.google-earth.kml+xml kml');
    header('Content-Disposition: attachment; filename="PositLogger.kml"');
    echo $kmlOutput;

  }
?>
