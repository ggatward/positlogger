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
    $expired = 0;
  }

  # Include required MySQL configuration file and functions
  require_once('includes/config.inc.php');
  require_once('includes/functions.inc.php');

  # Reset the session cookie
  reset_cookie_expiry();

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
    <script src="scripts/positlogger-gmapix.js"></script>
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

      <div id="content-menu">
        <ul class="nav-menu">
          <li><a href="main.php"><span>Map</span></a></li>
          <li><a href="user.php"><span>User Details</span></a></li>
          <li><a href="devices.php"><span>My Devices</span></a></li>
          <li class="selected"><a href="faq.php"><span>FAQ</span></a></li>
          <li><a href="stats.php"><span>Site Statistics</span></a></li>
          <li><a href="logout.php"><span>Logout</span></a></li>
        </ul>
        <span class="username"><? echo $username; ?></span>
      </div>

      <div id="content">
        <div id="container" class="index">

          <h1>Frequently Asked Questions.</h1>

          <p><b>I turned on APRS, but my positions don't always appear to be sent to APRS?</b><br>
            There are some limitations with the sending of messages to APRS. By default, SPOT devices send a position every 
            10 minutes, so to avoid abusing the SPOT servers we only collect SPOT postions once every 10 minutes. Positions
            are then sent to APRS every minute.</p>
            <p>For SPOT3 devices using ULTIMATE or EXTREME TRACK features, this results in posits being 'dropped' by APRS.FI 
            as a batch of posits arrive within a few seconds of each other, yet the location has changed too much in that 
            short time. APRS.FI apply 'adaptive rate limiting' to drop the 'delayed' positions.</p>
            <p>The bottom line is that for any SPOT device, one posit every 10 minutes is the rate supported by PositLogger.</p>
            <p>You can check if this is happening by looking at the 'Raw Packets' data on the APRS.FI site for your call.</p>
            <p>For HFRC devices, we do not encourage sending more GPS beacons than necessary, as the HF bandwidth is somewhat 
            limited, with each GPS message taking 20-30 seconds to transmit. HFRC and PositLogger will rate limit GPS posits 
            to APRS to allow all members to use the service.</p>
          </p>

        </div>

        <div id="googlelogo-index">
          <img src="http://maps.gstatic.com/mapfiles/google_white.png" width="62" height="24">
        </div>
        <div id="googleattr-index">
          Map data 2014 Google - <a href="http://www.google.com/intl/en-US_US/help/terms_maps.html" target="_blank">Terms of Use</a>
        </div>

        <div id="map_canvas"></div>
      </div> <!-- end of content -->

      <div id="footer">
        This site has been built as a hobby and is not to be relied on as a safety tool.
      </div>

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
