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
          <li><a href="index.php"><span>Home</span></a></li>
          <li class="selected"><a href="about.php"><span>About PositLogger</span></a></li>
          <li><a href="login.php"><span>Login</span></a></li>
        </ul>
      </div>

      <div id="content">
        <div id="container" class="index">

          <h1>About PositLogger.</h1>

          <p><b>Which devices are supported?</b><br>
            PositLogger is currently capable of logging GPS positions from 
            <a href="http://www.findmespot.com" target="_blank">SPOT Trackers</a> and the
            <a href="http://www.hfradioclub.com.au" target="_blank">HF Radio Club</a>.
          </p>

          <p><b>Does PositLogger replace my SPOT subscription?</b><br>
            No. PositLogger collects SPOT positions via an XML feed that is associated with your SPOT Share Page. 
            You must therefore have a current SPOT subscription. 
            In order to configure PositLogger to collect your SPOT positions, you need to provide your SPOT ESN, 
            Share Page URL and optionally your Share Page password (if you configured a private share).
          </p>

          <p><b>Hang on - Does that mean someone else can add my SPOT device?</b><br>
            No. Only you as the owner of the SPOT device can add it to PositLogger.<br>
            After adding your SPOT device, you will be required to send an "OK" message containing a specific PIN.<br>
            You must do this through your regular SPOT profile. Only after the OK message with the correct PIN has
            been received by PositLogger will your positions be logged.
          </p>

          <p><b>I am a HF Radio Club member - How can I use PositLogger?</b><br>
            If your radio is capable of sending your current GPS position via SelCall, and you have this feature as part 
            of your HFRC subscription, you can use PositLogger. PositLogger collects HFRC positions via an XML feed that is
            associated with your HFRC Member ID. Simply provide your Member ID and Selcall, and PositLogger will do the rest.

          <p><b>I am an Amateur Radio operator - Can I forward positions to APRS?</b><br>
            Yes you can. If the AR option is enabled in your PositLogger profile (currently set only by an administrator) 
            you can select whether positions for individual devices are sent to the APRS network.<br>
          </p>

          <p><b>This sounds cool! Do I need to pay?</b><br>
            No. Since you are already paying subscription fees to your upstream service provider, we don't believe it would
            be fair to ask you to pay again.
          </p>

          <p><b>What about supporting XXX device?</b><br>
            We are open to adding support for any other publically accessible tracking devices. <br>
            If you can provide details on how position reports can be collected for additional device types, 
            we can see if we can implement support for them.
          </p>

          <p><b>Can I try it out?</b><br>
            There is a demo account available that you can use to see what PositLogger can do.<br>
            Login with a username and password of <b><i>demo</i></b>. This account has been pre-populated with various position 
            reports so you can get a feel for what PositLogger can offer.
          </p>

          <p><b>How do I contact you?</b><br>
            You can contact us by dropping an email to <a href="admin@positlogger.net">admin@positlogger.net</a>
          <p>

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
