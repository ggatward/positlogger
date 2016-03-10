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

  $success = 99;
  if (isset($_GET["login"])) {
    $reason = $_GET["login"];
    if ($reason == "access_denied") {
      $success = 1;
    }
    if ($reason == "reset") {
      $success = 2;
    }
    if ($reason == "invalid") {
      $success = 3;
    }
    if ($reason == "newprof") {
      $success = 4;
    }
    if ($reason == "inactive") {
      $success = 5;
    }
  }

  // Check browser compatibility
  if(preg_match('/MSIE [4-9]/',$_SERVER['HTTP_USER_AGENT'])) {
    // if IE <= 9
    $isoldie = 1;
  } else {
    // Other browsers (Incl IE11+)
    $isoldie = 0;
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
          <li class="selected"><a href="login.php"><span>Login</span></a></li>
        </ul>
      </div>

      <div id="content">

        <div id="alertbox" class="login">
          <? if($success == 1) { ?>
            <div class="alert-box error"><span>error: </span>You must be logged in to access that page.</div>
          <? } ?>
          <? if($success == 2) { ?>
            <div class="alert-box success"><span>success: </span>Password reset successfully<br>
               Your new password has been sent to your email address.
            </div>
          <? } ?>
          <? if($success == 3) { ?>
            <div class="alert-box error"><span>error: </span>An invalid username or password was entered.</div>
          <? } ?>
          <? if($success == 4) { ?>
            <div class="alert-box success"><span>success: </span>Profile created successfully<br>
              An email with activation instructions has been sent to your email address.
            </div>
          <? } ?>
          <? if($success == 5) { ?>
            <div class="alert-box error"><span>error: </span>Your account has not been activated yet.<br>
              Check your email for the activation link.
            </div>
          <? } ?>

          <? if($isoldie == 1) { ?>
            <div class="alert-box warning"><span>warning: </span>Unsupported Internet Explorer version detected.<br>
               This site is optimized for <b>Chrome</b>, <b>Firefox</b> and <b>IE 10+</b><br>
               Proceeding to login using this browser may result in this site not functioning correctly.<br>
               <i>If you are using IE 10 or later, please ensure that "Compatibility View" is turned OFF</i>
            </div>
          <? } ?>
 
        </div> <!-- end of messagebar -->

        <div id="login" class="login">
          <form id="login-form" method="post" action="includes/login.inc.php">
            <h1>Log In</h1>
            <div>
              <p>Username:</p>
              <input type="text" class="normal" name="username" id="username" placeholder="Username" autofocus required>
            </div>
            <div>
              <p>Password:</p>
              <input type="password" class="normal" name="password" id="password" placeholder="Password" required>
            </div>
            <div>
              <button type="submit" class="LoginButton" value="" name="">Log in</button>
              <a href="reset.php">Lost your password?</a>
              <a href="register.php">Register</a>
            </div>
          </form>
        </div> <!-- end of login -->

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
