<!DOCTYPE html>
<?php
  header("X-UA-Compatible: IE=Edge");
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
        <div id="container" class="index">

          <h1>Welcome to PositLogger.</h1>

          <p>Want to be able to see the position plots of all of your online GPS tracking devices on a single map?</p>
          <h3>With PositLogger, you can!</h3>

          <p><b>Multiple Device Support</b><br>
            PositLogger provides a way to aggregate GPS position reports from various tracking devices, and display the 
            results on a single map. 
          </p>

          <p><b>Position Search</b><br>
            PositLogger stores postions indefinately, allowing you to search and display specific date ranges.<br>
            Search results can also be downloaded as a KML file, for use in Google Earth.
          </p>

          <p><b>Amateur Radio - APRS</b><br>
            If you are an amateur Radio operator, PositLogger can automatically send your latest location into the APRS network.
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


    <noscript><b>JavaScript must be enabled in order for you to use Google Maps.</b>
      However, it seems JavaScript is either disabled or not supported by your browser.
      To view Google Maps, enable JavaScript by changing your browser options, and then
      try again.
    </noscript>

  </body>
</html>
