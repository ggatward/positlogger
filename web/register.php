<!DOCTYPE html>
<?php
require_once('includes/config.inc.php');
require_once('includes/functions.inc.php');

session_start();
header("X-UA-Compatible: IE=Edge");

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] == true) {
  // If user is already logged in, redirect to main page
  redirect('main.php');
} else {
  $reason = 99;
  if(isset($_GET["result"])) {
    $reason = $_GET["result"];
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
          <? if($reason == 1) { ?>
            <div class="alert-box error"><span>error: </span>That username is not available</div>
          <? } ?>
          <? if($reason == 2) { ?>
            <div class="alert-box error"><span>error: </span>The email addresses did not match</div>
          <? } ?>
          <? if($reason == 3) { ?>
            <div class="alert-box error"><span>error: </span>The Captcha code was not entered correctly</div>
          <? } ?>
        </div> <!-- end of messagebar -->

        <div id="register" class="login">
          <form id="register-form" method="post" action="includes/register.inc.php">
            <h1>Create New Profile</h1>
              <p>Enter Username:</p>
              <input type="text" id="username" class="normal" name="username" placeholder="Username" autofocus required>
              <p>Enter Email Address:</p>
              <input type="email" id="noicon" class="normal" name="email1" placeholder="Email Address" required>
              <p>Verify Email Address:</p>
              <input type="email" id="noicon" class="normal" name="email2" placeholder="Verify Email" required>

              <p>Captcha:</p>
            <div id="captchadiv">  
              <img id="captcha" src="securimage/securimage_show.php" alt="CAPTCHA Image" >
              <input type="text" id="noicon" class="captcha" name="captcha_code" size="10" maxlength="6" placeholder="Captcha" required><br> 
              <a href="#" onclick="document.getElementById('captcha').src = 'securimage/securimage_show.php?' + Math.random(); return false">[ Different Image ]</a>
<object type="application/x-shockwave-flash" data="securimage/securimage_play.swf?audio_file=securimage/securimage_play.php&amp;bgColor1=#fff&amp;bgColor2=#fff&amp;iconColor=#777&amp;borderWidth=1&amp;borderColor=#000" width="19" height="19">
<param name="movie" value="securimage/securimage_play.swf?audio_file=securimage/securimage_play.php&amp;bgColor1=#fff&amp;bgColor2=#fff&amp;iconColor=#777&amp;borderWidth=1&amp;borderColor=#000" />
</object>
            </div>
            <div>
              <button type="submit" class="ResetButton" value="" name="">Submit</button>
            </div>
          </form>
        </div> <!-- end of reset -->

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
