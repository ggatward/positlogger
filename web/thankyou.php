<!DOCTYPE html>
<?php
  header("X-UA-Compatible: IE=Edge");

  if(!isset($_GET['action'])) {
    $reason = "cancel";
  } else {  
    $reason = $_GET['action'];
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
          <li class="selected"><a href="index.php"><span>Home</span></a></li>
          <li><a href="about.php"><span>About PositLogger</span></a></li>
          <li><a href="login.php"><span>Login</span></a></li>
        </ul>
      </div>

      <div id="content">
        <div id="paypalthanks" class="thanks">
          <? if ($reason == "thanks") { ?>
            <h1>Thank you for your donation.</h1>

            <p><b>Your donation has been processed</b><br>
              Your transaction has been completed and a receipt for your donation has been emailed to you.
            </p>

            <p>
              You may log into your account at <a href="http://www.paypal.com/au" target="_blank">PayPal</a> to view details 
              of this transaction.
            </p>

          <? } else { ?>
            <h1>Donation Cancelled.</h1>

            <p><b>Your donation has NOT been processed</b><br>
              Your transaction has been cancelled.</p>
          <? } ?>
 
          <p><a href="main.php">Return to PositLogger</a></p>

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


    <noscript><b>JavaScript must be enabled in order for you to use Google Maps.</b>
      However, it seems JavaScript is either disabled or not supported by your browser.
      To view Google Maps, enable JavaScript by changing your browser options, and then
      try again.
    </noscript>

  </body>
</html>
