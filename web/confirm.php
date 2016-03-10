<!DOCTYPE html>
<?php
  header("X-UA-Compatible: IE=Edge");

  # Include required MySQL configuration file and functions
  require_once('includes/config.inc.php');
  require_once('includes/functions.inc.php');

  # Read in the variable posted to us in the URL
  if (isset($_GET["email"])) {
    $emailposted = $_GET["email"];
  }
  if (isset($_GET["token"])) {
    $token = $_GET["token"];
  }
 
  # Connect to database
  $mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

  # Check connection
  if (mysqli_connect_errno()) {
    printf("Unable to connect to database: %s", 
    mysqli_connect_error());
    exit();
  }


  if (isset($emailposted)) {
    $sql = "SELECT * FROM siteusers WHERE email='$emailposted' AND emailverified='0'";
    $result = $mysqli->query($sql);

    # If one row is returned, username and password are valid
    if ($result->num_rows == 1) {
      # A valid email has been returned to us. Set the verified flag.
      $sql = "UPDATE siteusers SET emailverified=1 WHERE email='$emailposted'";
      $result = $mysqli->query($sql);
      $success = 2;
    } else {
      # Perform another query to see if the email address has already been validated
      $sql = "SELECT * FROM siteusers WHERE email='$emailposted' AND emailverified='1'";
      $result = $mysqli->query($sql);
      if ($result->num_rows == 1) {
        # The email has already been validated
        $success = 0;
      } else {
        # The email doesn't exist
        $success = 1;
      }
    }
  }

  if (isset($token)) {
    $sql = "SELECT userid FROM siteusers WHERE token='$token'";
    $result1 = $mysqli->query($sql);
    if ($result1->num_rows == 1) {
      while($row = mysqli_fetch_array($result1)) {
        $userid = $row['userid'];
        # So we found a userid with a matching token, let's set them to activated and let them know
        $sql = "UPDATE siteusers SET activated='1',emailverified='1' WHERE userid='$userid'";
        $result2 = $mysqli->query($sql);
        $success = 5;
      }
    } else {
      # No user with matching token found.
      $success = 6;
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


      <div id="content-menu">
        <ul class="nav-menu">
          <li><a href="index.php"><span>Home</span></a></li>
          <li><a href="about.php"><span>About PositLogger</span></a></li>
          <li><a href="login.php"><span>Login</span></a></li>
        </ul>
      </div>

      <div id="content">
        <div id="alertbox" class="login">
          <? if($success == 0) { ?>
            <div class="alert-box notice"><span>info: </span>Your email address has already been confirmed</div>
          <? } ?>
          <? if($success == 1) { ?>
            <div class="alert-box error"><span>error: </span>Cannot find Your email address in our system</div>
          <? } ?>
          <? if($success == 2) { ?>
            <div class="alert-box success"><span>success: </span>Thank You. Your email address has been confirmed</div>
          <? } ?>
          <? if($success == 5) { ?>
            <div class="alert-box success"><span>success: </span>Thank You. Your profile has been activated</div>
          <? } ?>
          <? if($success == 6) { ?>
            <div class="alert-box error"><span>error: </span>Unable to activate profile</div>
          <? } ?>
          <? if($success == 7) { ?>
            <div class="alert-box error"><span>error: </span>ARRGGHH!!</div>
          <? } ?>

        </div> <!-- end of messagebar -->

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


    <noscript><b>JavaScript must be enabled in order for you to use Google Maps.</b>
      However, it seems JavaScript is either disabled or not supported by your browser.
      To view Google Maps, enable JavaScript by changing your browser options, and then
      try again.
    </noscript>

  </body>
</html>
