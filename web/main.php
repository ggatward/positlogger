<!DOCTYPE html>
<?php
  header("X-UA-Compatible: IE=Edge");
  session_start();
  if (!isset($_SESSION['logged_in']))  {
    header('Location: login.php?login=access_denied' );
    die();
  }
  if (!isset($_COOKIE['LastActivity'])) {
  // last request was more than cookie expiry value
    $expired = 1;
    session_unset();     // unset $_SESSION variable for the run-time
    session_destroy();   // destroy session data in storage
    setcookie("LastActivity", "LastActivity", time()-3600, "/");
  } else {
    $username = $_SESSION['username'];
    $user_tz = $_SESSION['timezone'];
    $tzoffset = $_SESSION['tzoffset'];
    $expired = 0;
    date_default_timezone_set("Australia/Darwin");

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

    # Find the current user's devices
    $sql = "SELECT userid FROM siteusers WHERE username = '$username'";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $userid = $row['userid'];
    }

    # Find out if the user has any valid SPOT devices
    $sql = "SELECT esn FROM spotusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hasspot = $result->num_rows;
    $esnlist = array();
    while ($row = mysqli_fetch_array($result)) {
      $esn = $row['esn'];
      $esnlist[] = $esn;
    }

    # Find out if the user has any HFRC devices
    $sql = "SELECT selcal FROM hfrcusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hashfrc = $result->num_rows;
    $hfrclist = array();
    while ($row = mysqli_fetch_array($result)) {
      $selcal = $row['selcal'];
      $hfrclist[] = $selcal;
    }
  }
?>

<html>
  <head>
    <title>GPS Posit Logger</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="initial-scale=1.0, user-scalable=no" />
    <link rel="stylesheet" href="normalize.css"> 
    <link rel="stylesheet" href="positlogger.css"> 
    <link rel="stylesheet" href="scripts/jquery-ui-1.10.3.custom.css">
    <script src="http://maps.googleapis.com/maps/api/js?sensor=false" type="text/javascript"></script>
    <script src="scripts/jquery-1.9.1.js"></script>
    <script src="scripts/jquery-ui-1.10.3.custom.js"></script>
    <script src="scripts/positlogger-cookies.js"></script> 
    <script src="scripts/positlogger-gmap.js"></script>
    <script src="scripts/positlogger-misc.js"></script>
  </head>

  <body onload="load()">

    <div id="wrapper">
 
      <div id="header">
        <div id="header-left">
          <img src="images/positlogger-logo.png">
        </div>
        <div id="header-right">
          <img src="images/header-right.png">
        </div>
      </div> <!-- end of header -->

      <!-- Throw the session expired modal if needed -->
      <? if($expired == "1") { ?>
        <script>
          $(document).ready(function(){
            location.href='#sessionExpired';
          });
        </script>
      <? } ?>

      <div id="sidebar" class="sidebar">
        <h3>My Posits</h3>

        <div id="devicestats">
          <?php if($hashfrc >= 1) { ?>
            <p>HFRC Posits:<br>
            <? foreach($hfrclist as $selcal) {
                 $sql = "SELECT selcal FROM hfrcdata WHERE selcal = '$selcal'";
                 $result = $mysqli->query($sql);
                 $selcalcount = $result->num_rows;
                 echo "&nbsp;&nbsp;$selcal: $selcalcount<br>";
            } ?> 
            </p> 
          <? } ?>
          <?php if($hasspot >= 1) { ?>
            <p>SPOT Posits:<br>
            <? foreach($esnlist as $esn) { 
                 $sql = "SELECT mid FROM spotdata WHERE mid = '$esn'";
                 $result = $mysqli->query($sql);
                 $esncount = $result->num_rows;
                 echo "&nbsp;&nbsp;$esn: $esncount<br>";
            } ?>
            </p>
          <? } ?>
        </div> <!-- end of devicestats -->

        <div id="datechooser">
          <p>Display date range:</p>
          <form id="dateform">
            <label>From:</label>
            <?php if($username == "demo") { $lastmonth="2012-09-01"; } else {
              $lastmonth=date('Y-m-d',strtotime('-1 month' . date('Y-m-d'))); }
            ?>
            <input type="text" id="startDate" size="10" value="<?php echo $lastmonth; ?>"/>
            <label>To:</label>
            <?php if($username == "demo") { $today="2013-08-30"; } else {
              $today=date('Y-m-d'); }
            ?>
            <input type="text" id="endDate" size="10" value="<?php echo $today; ?>"/>
            <span class="datechooser-submit">
              <input id="dsearch" type="button" onclick="getLocations()" value="Search"/>
            </span>
          </form>
        </div> <!-- end of datechooser -->

        <div id="devicefilter">
          <p>Display Filter:</p>
          <form action="#">
            <?php if($hashfrc >= 1) { ?>
              <label><input type="checkbox" id="hfrcbox" onclick="boxclick(this,'hfrc')"> HF Radio Club</label>
            <? } ?>
            <?php if($hasspot >= 1) { ?>
              <label><input type="checkbox" id="spotbox" onclick="boxclick(this,'spot')"> SPOT</label>
            <? } ?>
          </form>
        </div> <!-- end of devicefilter -->

        <div id="positlist">
          <select id="locationSelect" style="width:100%;visibility:hidden"></select>
        </div> <!-- end of positlist -->

        <div id="linkbuttons">
          <a href="genkml.php" id="kmllink" style="display:none;">
            <img src="images/google_earth_link.gif" alt="Download as KML file">
          </a>

        </div> <!-- end of linkbuttons -->

        <!-- Show the paypal link if we are not the demo user -->
        <? if($username != "demo") { ?>
          <div id="paypal">
            Help support this website:
            <div id="paypalbtn">
              <a href="https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=F62HJ4XLEQ9UW">
              <img src="images/paypal-donate-button.png" height="50"></a>
            </div> <!-- end of paypalbtn -->

          </div> <!-- end of paypal -->
        <? } ?>

      </div> <!-- end of sidebar -->

      <div id="content-menu">
        <ul class="nav-menu">
          <li class="selected"><a href="main.php"><span>Map</span></a></li>
          <li><a href="user.php"><span>User Details</span></a></li>
          <li><a href="devices.php"><span>My Devices</span></a></li>
          <li><a href="faq.php"><span>FAQ</span></a></li>
          <li><a href="stats.php"><span>Site Statistics</span></a></li>
          <li><a href="logout.php"><span>Logout</span></a></li>
        </ul>
        <span class="username"><? echo $username; ?></span>
      </div>

      <div id="content">

        <!-- Visibility of alertbox is triggered from positlogger-gmap.js if no results returned -->
        <div id="alertbox" class="map">
          <div id="nopos" class="alert-box notice">
            <span>INFO: </span>No positions found within the selected date range.
          </div>
        </div> <!-- end of alertbox -->

        <div id="alertbox1" class="map">
          <div id="dateerr" class="alert-box error">
            <span>ERROR: </span>'To' date must be later than 'From' date.
          </div>
        </div> 

        <div id="alertbox2" class="map">
          <div id="samedateerr" class="alert-box error">
            <span>ERROR: </span>'To' date can not be the same as the 'From' date.
          </div>
        </div>

        <div id="googlelogo-main">
          <img src="http://maps.gstatic.com/mapfiles/google_white.png" width="62" height="24">
        </div>
        <div id="googleattr-main">
          Map data 2014 Google - <a href="http://www.google.com/intl/en-US_US/help/terms_maps.html" target="_blank">Terms of Use</a>
        </div>

        <div id="map_canvas"></div>
      </div> <!-- end of content -->

<!--
      <div id="map_legend"><h3>Legend</h3></div>
-->

<!--
      <div id="footer">
        <p>This is the page footer</p>
      </div> <!-- end of footer -->
-->

    </div> <!-- end of wrapper -->

    <div id="sessionExpired" class="modalDialog">
      <div>
        <a href="#close" title="Close" class="close">X</a>
        <h3>Session Expired</h3>
        <p>Your session has timed out due to inactivity.</p>
        <p>Click OK to return to the login.</p>
          <div id="buttons">
            <button type="button" class="SubmitButton" value="" onClick="location.href='login.php'">OK</button>
          </div>
      </div>
    </div> <!-- end of sessionExpired -->

    <noscript><b>JavaScript must be enabled in order for you to use Google Maps.</b>
      However, it seems JavaScript is either disabled or not supported by your browser.
      To view Google Maps, enable JavaScript by changing your browser options, and then
      try again.
    </noscript>

  </body>
</html>
