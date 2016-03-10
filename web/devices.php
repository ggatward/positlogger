<!DOCTYPE html>
<?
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
    $expired = 0;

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

    # Rudimentary check that APRS call is within spec
    function check_call_sign($callsign){
      return preg_match('=^[a-zA-Z]{1,2}\d[a-zA-Z]{2,4}-{0,1}\d{0,2}$=i', $callsign);
    }

    # Set the 'success' flag to other than 1 or 0 to hide the status update bar
    $success = 99;

    # See if we are called as the result of submitting a form - if so process that first.
    if(isset($_POST['updatespot'])) {
      reset_cookie_expiry();
      if($_POST['esn'] != "") {
        $esn = $_POST['esn'];
        $spoturl = $_POST['spoturl'];
        if(isset($_POST['spotpasswd'])) { $spotpasswd = $_POST['spotpasswd']; }
        if(isset($_POST['spotaprscall'])) { $spotaprscall = $_POST['spotaprscall']; }
        if(isset($_POST['spotaprstype'])) { $spotaprstype = $_POST['spotaprstype']; }
        if(isset($_POST['spotaprssym'])) { $spotaprssym = $_POST['spotaprssym']; }
        if(isset($_POST['spotaprsobjname'])) { $spotaprsobjname = $_POST['spotaprsobjname']; }
        if(isset($_POST['spotaprsmsg'])) { $spotaprsmsg = $_POST['spotaprsmsg']; }
        if(isset($_POST['enablespotaprs'])) {
          $aprson = 1;
          // Validate that the required APRS fields are present
          if(! check_call_sign($spotaprscall)) {
            $aprson = 0;
            $spotaprscall = "";
            $success = 3;
          } else {
            $success = 1;
            // Force callsign to uppercase
            $spotaprscall = strtoupper($spotaprscall);
          }
        } else {
          $aprson = 0;
          $success = 1;
        }

        if($username == "demo") {
          $sql = "UPDATE spotusers SET sharecode='1a2b3c4d5e6f7g8h9iABCDEFabcdef123' WHERE esn = '$esn'";
        } else {
          $sql = "UPDATE spotusers SET sharecode='$spoturl',feedpwd='$spotpasswd',aprscall='$spotaprscall',aprstype='$spotaprstype',aprsobjname='$spotaprsobjname',aprssym='$spotaprssym',aprsmsg='$spotaprsmsg',aprsenable='$aprson' WHERE esn = '$esn'";
        }
        $result = $mysqli->query($sql);
        if(! $result) { die('Could not update data: ' . mysqli_error()); }
      }
    }

    if(isset($_POST['updatehfrc'])) {
      reset_cookie_expiry();
      if($_POST['selcal'] != "") {
        $selcal = $_POST['selcal'];
        $hfrcaprscall = $_POST['hfrcaprscall'];
        $hfrcaprssym = $_POST['hfrcaprssym'];
        $hfrcaprsmsg = $_POST['hfrcaprsmsg'];
        if(isset($_POST['enablehfrcaprs'])) {
          $aprson = 1;
          // Validate that the required APRS fields are present
          if(! check_call_sign($hfrcaprscall)) {
            $aprson = 0;
            $hfrcaprscall = "";
            $success = 3;
          } else {
            $success = 1;
            // Force callsign to uppercase
            $hfrcaprscall = strtoupper($hfrcaprscall);
          }
        } else {
          $aprson = 0;
          $success = 1;
        }
        if($username == "demo") {
          $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'";
        } else {
          $sql = "UPDATE hfrcusers SET aprscall='$hfrcaprscall',aprssym='$hfrcaprssym',aprsmsg='$hfrcaprsmsg',aprsenable='$aprson' WHERE selcal = '$selcal'";
        }
        $result = $mysqli->query($sql);
        if(! $result) { die('Could not update data: ' . mysqli_error()); }
      }
    }

    ###########################################################################
    #
    # Add Devices

    if(isset($_POST['addspot'])) {
      reset_cookie_expiry();
      $userid = $_POST['userid'];
      $esn = $_POST['esn'];
      $sharecode = $_POST['sharecode'];
      $sharepass = $_POST['sharepass'];
      # Set a random 4 digit authcode
      $digits = 4;
      $authcode = rand(pow(10, $digits-1), pow(10, $digits)-1);

      if (strpos($sharecode,'http://share.findmespot.com/shared/faces/viewspots.jsp?glId=') !== false) {
        $origcode=$sharecode;
        # Strip out everthing following the = as the sharecode
        $sharecode=substr($origcode, strpos($origcode, "=") + 1);;
      }

      if($username == "demo") {
        $sql = "UPDATE spotusers SET sharecode='1a2b3c4d5e6f7g8h9iABCDEFabcdef123' WHERE esn = '$esn'";
      } else {
        $sql = "INSERT INTO spotusers SET esn='$esn',sharecode='$sharecode',feedpwd='$sharepass',userid='$userid',authcode='$authcode'";
      }
      $result = $mysqli->query($sql);

      if(! $result) {
        $success = 5;
      } else {
        # Send email to the owner explaining the authentication process to follow
        $sql = "SELECT email FROM siteusers WHERE userid='$userid'";
        $result = $mysqli->query($sql);
        while($row = mysqli_fetch_array($result)) {
          $email = $row['email'];
        }

        $message = "<html><body>";
        $message .= "<p>In order to verify the link between your SPOT ESN and the feed code entered, please follow the following steps.</p>";
        $message .= "<p>1. Login to your SPOT account and configure the \"OK\" message to read <b>\"VERIFY $authcode\"</b></p>";
        $message .= "<p>2. Send an \"OK\" message</p>";
        $message .= "<p>When the PositLogger system sees your OK message containing this code, the share URL has been verified and you will receive another email to let you know that you can continue to configure your device.</p>";
        $message .= "<p></p>";
        $message .= "<p>The ESN you entered was <b>$esn</b></p>";
        if ($origcode) {
          $message .= "<p>The share string you entered was $origcode</p>";
          $message .= "<p>This seems to be the entire URL... we have extracted the required string as <b>$sharecode</b></p>";
        } else {
          $message .= "<p>the share string you entered was <b>$sharecode</b></p>";
        }
        $message .= "</body></html>";
        $headers = "From: verify@positlogger.net\r\n";
        $headers .= "Reply-To: null@positlogger.net\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
        if($username != "demo") {
          mail($email, 'PositLogger Needs to verify your SPOT share URL', $message, $headers);
        }

        # Set the success flag to tell the user the action was all good
        $success = 4;
      }
    }

    if(isset($_POST['addhfrc'])) {
      reset_cookie_expiry();
      $userid = $_POST['userid'];
      $selcal = $_POST['selcal'];
      $member = $_POST['member'];
      if($username == "demo") {
        $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'";
      } else {
        $sql = "INSERT INTO hfrcusers SET member='$member',selcal='$selcal',userid='$userid'";
      }
      $result = $mysqli->query($sql);
      if(! $result) {
        $success = 5;
      } else {
        $success = 4;
      }
    }

    ############################################################################
    #
    # Delete Devices
    if(isset($_POST['deletespot'])) {
      reset_cookie_expiry();
      $esn = $_POST['esn'];
      if($username == "demo") {
        $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'"; 
      } else {
        $sql = "DELETE FROM spotusers WHERE esn='$esn'";
      }
      $result = $mysqli->query($sql);
      if(! $result) {
        $res1 = 0;
      } else {
        $res1 = 1;
      }
      if($username == "demo") {
        $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'";
      } else {
        $sql = "DELETE FROM spotdata WHERE mid='$esn'";
      }
      $result = $mysqli->query($sql);
      if(! $result) {
        $res2 = 0;
      } else {
        $res2 = 1;
      }
      if($res1 = 1 && $res2 = 1 ) { $success = 6; } # Device and posits deleted
      if($res1 = 0 && $res2 = 0 ) { $success = 7; } # Device NOT deleted, Posits NOT deleted
      if($res1 = 1 && $res2 = 0 ) { $success = 8; } # Device deleted but posits not
      if($res1 = 0 && $res2 = 1 ) { $success = 9; } # Device NOT deleted, Posits deleted
    }

    if(isset($_POST['deletehfrc'])) {
      reset_cookie_expiry();
      $selcal = $_POST['selcal'];
      if($username == "demo") {
        $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'";
      } else {
        $sql = "DELETE FROM hfrcusers WHERE selcal='$selcal'";
      }
      $result = $mysqli->query($sql);
      if(! $result) {
        $res1 = 0;
      } else {
        $res1 = 1;
      }
      if($username == "demo") {
        $sql = "UPDATE hfrcusers SET aprscall='VK9XX-13' WHERE selcal = '1234'";
      } else {
        $sql = "DELETE FROM hfrcdata WHERE selcal='$selcal'";
      }
      $result = $mysqli->query($sql);
      if(! $result) {
        $res2 = 0;
      } else {
        $res2 = 1;
      }
      if($res1 = 1 && $res2 = 1 ) { $success = 6; } # Device and posits deleted
      if($res1 = 0 && $res2 = 0 ) { $success = 7; } # Device NOT deleted, Posits NOT deleted
      if($res1 = 1 && $res2 = 0 ) { $success = 8; } # Device deleted but posits not
      if($res1 = 0 && $res2 = 1 ) { $success = 9; } # Device NOT deleted, Posits deleted
    }

    ############################################################################
    #
    # Retrieve current device data
    $sql = "SELECT userid,aprs FROM siteusers WHERE username = '$username'";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $userid = $row['userid'];
      $aprs = $row['aprs'];
    }

    # Find out if hte user has any SPOT devices
    $sql = "SELECT * FROM spotusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hasspot = $result->num_rows;

    # Find out if hte user has any HFRC devices
    $sql = "SELECT * FROM hfrcusers WHERE userid = '$userid'";
    $result = $mysqli->query($sql);
    $hashfrc = $result->num_rows;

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
    <script src="scripts/jquery-1.9.1.js"></script>
    <script src="scripts/jquery-ui-1.10.3.custom.js"></script>
    <script src="scripts/positlogger-cookies.js"></script>
    <script src="scripts/positlogger-misc.js"></script>
 
    <!-- Script to load content div on change of dropdown data -->
    <script>
      $(window).load(function(){
        $("select").on("change", function() {
          $("#" + $(this).val()).show().siblings().hide();
          showEditDevice();
        });
      });
    </script>


  </head>

  <body>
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
        <h3>Edit Devices</h3>

        <div id="deviceadd">
          <button type="button" class="AddDevButton" value="" onClick="showNewDevList()">Add New Device</button>
        </div> <!-- end of deviceadd -->

        <div id="devicelist">
          <p>Select Device:</p>
          <select>
            <option value="" selected="selected"> </option>
            <?php
              if($hasspot >= 1) {
                $sql = "SELECT esn FROM spotusers WHERE userid = '$userid'";
                $result = $mysqli->query($sql);
                while($row = mysqli_fetch_array($result)) {
                  $esn = $row['esn'];
                  echo "<option value='spot-$esn'>SPOT ESN $esn</option>";
                }
              }

              if($hashfrc >= 1) {
                $sql = "SELECT selcal FROM hfrcusers WHERE userid = '$userid'";
                $result = $mysqli->query($sql);
                while($row = mysqli_fetch_array($result)) {
                  $selcal = $row['selcal'];
                  echo "<option value='hfrc-$selcal'>HF Radio Club Selcal $selcal</option>";
                }
              }
            ?>
          </select>
        </div> <!-- end of devicelist -->

      </div> <!-- end of sidebar -->




      <div id="content-menu">
        <ul class="nav-menu">
          <li><a href="main.php"><span>Map</span></a></li>
          <li><a href="user.php"><span>User Details</span></a></li>
          <li class="selected"><a href="devices.php"><span>My Devices</span></a></li>
          <li><a href="faq.php"><span>FAQ</span></a></li>
          <li><a href="stats.php"><span>Site Statistics</span></a></li>
          <li><a href="logout.php"><span>Logout</span></a></li>
        </ul>
        <span class="username"><? echo $username; ?></span>
      </div>

      <div id="content">

        <div id="alertbox" class="normal">
          <? if($success == 1) { ?>
            <div class="alert-box success"><span>success: </span>Data updated successfully.</div>
          <? } elseif($success == 2) { ?>
            <div class="alert-box error"><span>error: </span>The data was not updated successfully.</div>
          <? } elseif($success == 3) { ?>
            <div class="alert-box error"><span>error: </span>You must enter a valid callsign to enable APRS forwarding.</div>
          <? } elseif($success == 4) { ?>
            <div class="alert-box success"><span>success: </span>The device was added successfully</div>
          <? } elseif($success == 5) { ?>
            <div class="alert-box error"><span>error: </span>The device could not be added</div>
          <? } elseif($success == 6) { ?>
            <div class="alert-box success"><span>success: </span>The device was deleted successfully</div>
          <? } elseif($success == 7) { ?>
            <div class="alert-box error"><span>error: </span>The device could not be deleted</div>
          <? } elseif($success == 8) { ?>
            <div class="alert-box warning"><span>warning: </span>The device was deleted, however the posits could not</div>
          <? } elseif($success == 9) { ?>
            <div class="alert-box warning"><span>warning: </span>Posits were deleted but the device could not be removed</div>
          <? } ?>
        </div> <!-- end of messagebar -->

<!-- - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -->


        <div id="EditDevice" class="stdtable">
          <?
            // This chunk dynamically builds the device detail forms
            if($hasspot >= 1) {
              $sql = "SELECT * FROM spotusers WHERE userid = '$userid'";
              $result = $mysqli->query($sql);
              while($row = mysqli_fetch_array($result)) {
                $esn = $row['esn'];
                $spoturl = $row['sharecode'];
                $spotpasswd = $row['feedpwd'];
                $spotaprscall = $row['aprscall'];
                $spotaprstype = $row['aprstype'];
                $spotaprssym = $row['aprssym'];
                $spotaprsobjname = $row['aprsobjname'];
                $spotaprsmsg = $row['aprsmsg'];
                $spotverified = $row['verified'];
                $aprson = $row['aprsenable'];
                if($aprson == 1) {
                  $aprschecked = "checked";
                } else {
                  $aprschecked = "";
                }
                if("$spotaprstype" == "OBJ") {
                  $poschecked = "";
                  $objchecked = "checked";
                } else {
                  $poschecked = "checked";
                  $objchecked = "";
                } ?>

          <form name="<? echo 'spot-'.$esn ?>" method='post' id="<? echo 'spot-'.$esn ?>" style='display:none' action="<? echo $_SERVER['PHP_SELF'] ?>">
            <h3><? echo "Edit SPOT Device ".$esn ?></h3>
            <table>
              <tr>
                <td>SPOT ESN: </td>
                <td><input type="text" class="serialhidden" disabled name="desn" value="<? echo $esn; ?>">
                  <? if($spotverified == 1) { ?>
                    <span style="color:green">Verified</span>
                  <? } elseif($spotverified == 0) { ?>
                    <span style="color:red">Unverified</span>
                  <? } ?>
                  <input type="hidden" name="esn" value="<? echo $esn; ?>">
                </td>
              </tr>
              <tr>
                <td>SPOT Share String: </td>
                <td><input type="text" class="spoturl" size="40" name="spoturl" required value="<? echo $spoturl; ?>" placeholder="SPOT Share String"></td>
              </tr>
              <tr>
                <td>Share Share Password: </td>
                <td><input type="text" name="spotpasswd" class="password" value="<? echo $spotpasswd; ?>" placeholder="Optional"></td>
              </tr>
              <? if($aprs == 1): ?>
                <tr>
                  <td>Enable Send to APRS: </td>
                  <td><input type="checkbox" name="enablespotaprs" <? echo $aprschecked ?>></td>
                </tr>
                <tr>
                  <td>APRS Type: </td>
                  <td>
                    <input type="radio" name="spotaprstype" id="pos" value="POS" <? echo $poschecked ?>>
                    <label for="pos">POSIT</label>
                    <input type="radio" name="spotaprstype" id="obj" value="OBJ" <? echo $objchecked ?>>
                    <label for="obj">OBJECT</label>
                  </td>
                </tr>
                <tr>
                  <td>APRS Posit Callsign: </td>
                  <td><input type="text" class="aprscall" name="spotaprscall" value="<? echo $spotaprscall; ?>" placeholder="APRS Call"></td>
                </tr>
                <tr>
                  <td>APRS Object Name: </td>
                  <td><input type="text" class="aprsobj" name="spotaprsobjname" value="<? echo $spotaprsobjname; ?>" placeholder="APRS Object Name"></td>
                </tr>
                <tr>
                  <td>APRS Symbol: </td>
                  <td>
                    <select name="spotaprssym">
                      <option value="<? echo $spotaprssym ?>" selected="selected"><? echo $spotaprssym ?></option>
                      <option value="4WD">4WD</option>
                      <option value="Balloon">Balloon</option>
                      <option value="Boat">Boat</option>
                      <option value="Canoe">Canoe</option>
                      <option value="Car">Car</option>
                      <option value="Helicopter">Helicopter</option>
                      <option value="Horse">Horse</option>
                      <option value="Motorbike">Motorbike</option>
                      <option value="Person">Person</option>
                      <option value="Plane">Plane</option>
                      <option value="Pushbike">Pushbike</option>
                      <option value="Train">Train</option>
                      <option value="Tractor">Tractor</option>
                      <option value="Truck">Truck</option>
                      <option value="Van">Van</option>
                      <option value="Yacht">Yacht</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td>APRS Message: </td>
                  <td><input type="text" class="aprsmsg" name="spotaprsmsg" value="<? echo $spotaprsmsg; ?>" placeholder="Blah"></td>
                </tr>
              <? endif; ?>
            </table>

            <? if($aprs == 1): ?>
              <div id="SPOTaup">
                <center><b>SPOT to APRS Limitation</b></center>
                <p>Users with SPOT devices that send positions at intervals less than 10 minutes are advised that 
                although PositLogger will collect these positions from SPOT, they may be dropped by the APRS 
                network. These include ULTIMATE-TRACK and EXTREME-TRACK messages from SPOT3 devices.</p>
                <p>This limitation is due to APRS.FI discarding positions that have changed too much within a 
                specified time period. PositLogger currently collects positions from SPOT at an interval that does
                not abuse the SPOT servers, resulting in a delay of up to 10 minutes between transmission from the 
                SPOT to sending to APRS, which causes the upstream problem at APRS.FI</p>
              </div>
            <? endif; ?>



            <button type="submit" class="SubmitButton" value="" name="updatespot">Update</button>
            <button type="button" class="DeleteButton" value="" onClick="location.href='#DeleteSPOT'">Delete</button>
          </form>
              <?
              } // End While
            }   // End If

            if($hashfrc >= 1) {
              $sql = "SELECT * FROM hfrcusers WHERE selcal = '$selcal'";
              $result = $mysqli->query($sql);
              while($row = mysqli_fetch_array($result)) {
                $selcal = $row['selcal'];
                $hfrcmember = $row['member'];
                $hfrcaprscall = $row['aprscall'];
                $hfrcaprssym = $row['aprssym'];
                $hfrcaprsmsg = $row['aprsmsg'];
                $aprson = $row['aprsenable'];
                if($aprson == 1) {
                  $aprschecked = "checked";
                } else {
                  $aprschecked = "";
                } ?>

          <form name="<? echo 'hfrc-'.$selcal ?>" method='post' id=<? echo 'hfrc-'.$selcal ?> style='display:none' action="<? echo $_SERVER['PHP_SELF'] ?>">
            <h3><? echo "Edit HFRC Selcal ".$selcal ?></h3>
            <table width="60%">
              <tr>
                <td>HFRC Member ID: </td>
                <td>
                  <input type="text" class="serialhidden" disabled name="dselcal" value="<? echo $hfrcmember; ?>">
                  <input type="hidden" name="member" value="<? echo $hfrcmember; ?>"></td>
              </tr>
              <tr>
                <td>HFRC Selcal: </td>
                <td>
                  <input type="text" class="serialhidden" disabled name="dselcal" value="<? echo $selcal; ?>">
                  <input type="hidden" name="selcal" value="<? echo $selcal; ?>"></td>
              </tr>

              <? if($aprs == 1): ?>
                <tr>
                  <td>Enable Send to APRS: </td>
                  <td><input type="checkbox" name="enablehfrcaprs" <? echo $aprschecked ?>></td>
                </tr>
                <tr>
                  <td>APRS Posit Callsign: </td>
                  <td><input type="text" class="aprscall" name="hfrcaprscall" value="<? echo $hfrcaprscall; ?>" placeholder="APRS Call"></td>
                </tr>
                <tr>
                  <td>APRS Symbol: </td>
                  <td>
                    <select name="hfrcaprssym">
                      <option value="<? echo $hfrcaprssym ?>" selected="selected"><? echo $hfrcaprssym ?></option>
                      <option value="4WD">4WD</option>
                      <option value="Balloon">Balloon</option>
                      <option value="Boat">Boat</option>
                      <option value="Canoe">Canoe</option>
                      <option value="Car">Car</option>
                      <option value="Helicopter">Helicopter</option>
                      <option value="Horse">Horse</option>
                      <option value="Motorbike">Motorbike</option>
                      <option value="Person">Person</option>
                      <option value="Plane">Plane</option>
                      <option value="Pushbike">Pushbike</option>
                      <option value="Train">Train</option>
                      <option value="Tractor">Tractor</option>
                      <option value="Truck">Truck</option>
                      <option value="Van">Van</option>
                      <option value="Yacht">Yacht</option>
                    </select>
                  </td>
                </tr>
                <tr>
                  <td>APRS Message: </td>
                  <td><input type="text" class="aprsmsg" name="hfrcaprsmsg" value="<? echo $hfrcaprsmsg; ?>" placeholder="Blah"></td>
                </tr>
              <? endif; ?>
            </table>
 
            <? if($aprs == 1): ?>
              <div id="HFRCaup">
                <center><b>HFRC to APRS Acceptable Usage Policy</b></center>
                <p>The HFRC radio network is not intended for continuous position updates, due to the time required
                to send a GPS position message and the characteristics of the HF spectrum. Excessive sending of GPS
                Position messages on the HFRC network ties up the HFRC Bases and denies other users access.</p>
                <p>PositLogger deliberately limits the frequency that positions are sent to APRS in order to discourage
                excessive position reporting via the HFRC network.</p>
                <p>PositLogger and the HFRC reserve the right to suspend GPS position reporting for users that abuse
                this service.</p>
              </div>
            <? endif; ?>

            <button type="submit" class="SubmitButton" value="" name="updatehfrc">Update</button>
            <button type="button" class="DeleteButton" value="" onClick="location.href='#DeleteHFRC'">Delete</button>
          </form>
          <?
              } // End While
            }   // End If
          ?>
        </div> <!-- end of EditDevice -->


        <div id="NewDevList" class="AddDev" style="display:none">
          <h3>Add A New Device</h3>
          <p>Please select the device type to add from the list below.</p>
          <table>
            <tr>
              <td><a href="#" onclick="showAddSpotDevice()"><img src="images/spot2color.png" alt="SPOT"></a></td>
              <td><a href="#" onclick="showAddHfrcDevice()"><img src="images/hfrc_hires.png" alt="HFRC" width="150px"></a></td>
            </tr>
          </table>
          <button type="button" class="SubmitButton" value="" onclick="hideNewDevList()">Cancel</button>
        </div> <!-- end of NewDevList -->


        <div id="AddSpotDevice" class="stdtable" style="display:none">  <!-- Div shown when adding a new device -->
          <form name="addspot" method="post" id="addspot" action="<? echo $_SERVER['PHP_SELF'] ?>">
            <h3>Add New SPOT Device</h3>
            <p>So that this site can collect and process your SPOT trackers position reports, we need to
            know a few details about your device.</p>
            <p>The ESN is the Electronic Serial Number, located inside the battery compartment of the SPOT</p>
            <p>The Share String is the unique portion of the Share URL from the SPOT website that identifies
               your share page. When you view your share page, it will be the portion of the URL following
               the <span class="url">?glId=</span> as indicated in red in the example below:</p>
            <p><span class="url">https://share.findmespot.com/shared/faces/viewspots.jsp?glId=<span class="red">1akDqMLTapNvjS8TE1ZhBQxuJybnN6q3A</span></span></p>
            <p>If your SPOT share page is private (password protected), enter the password - this will allow
               this site to collect your position reports. If you don't have a password protected share page,
               leave the password blank.</p>
            <table>
              <tr>
                <td>SPOT ESN: </td>
                <td><input type="text" class="serial" name="esn" required></td>
              </tr>
              <tr>
                <td>SPOT Share String: </td>
                <td><input type="text" class="spoturl" name="sharecode" required size="40"></td>
              </tr>
              <tr>
                <td>SPOT Share Password: </td>
                <td><input type="text" class="password" name="sharepass" placeholder="Optional"></td>
              </tr>
            </table>
            <input type="hidden" name="userid" value="<? echo $userid ?>">
              <div class="buttons">
                 <button type="submit" class="SubmitButton" value="" name="addspot">Add Device</button>
              </div>
          </form>
        </div> <!-- end of AddSpotDevice -->
 
        <div id="AddHfrcDevice" class="stdtable" style="display:none"> 
          <form name="addhfrc" method="post" id="addhfrc" action="<? echo $_SERVER['PHP_SELF'] ?>">
            <h3>Add New HF Radio Club Logger Device</h3>
            <p>So that this site can collect and process your HF Radio Club position reports, we need to
            know both your HFRC Member Number and your four digit Selcal (Note that your Member ID is <i>NOT</i> 
            the same as your Selcal.)</p>
            <table>
              <tr>
                <td>HFRC Member ID: </td>
                <td><input type="text" class="serial" name="member" required></td>
              </tr>
              <tr>
                <td>HFRC Selcal: </td>
                <td><input type="text" class="serial" name="selcal" required></td>
              </tr>
            </table>
            <input type="hidden" name="userid" value="<? echo $userid ?>">

<!--
            <div id="HFRCaup">
              <center><b>HFRC/PositLogger Acceptable Usage Policy</b></center>
              <p>The HFRC radio network is not intended for continuous position updates. Excessive sending of GPS 
              Position messages on the HFRC network ties up the HFRC Bases and denies other users access.</p>
              <p>The HFRC has requested that users be mindful of other users on the network and limit the use of
              GPS position messages to major points of interest and/or campsites.</p>
              <p>PositLogger and the HFRC reserve the right to suspend GPS position reporting for users that abuse 
              this service.</p>
-->
              <div class="buttons">
                <button type="submit" class="SubmitButton" value="" name="addhfrc">Add Device</button> 
              </div>
<!--
            </div>
-->
          </form>
        </div> <!-- end of AddHfrcDevice -->


      </div> <!-- end of content -->

    </div> <!-- end of wrapper -->

    <div id="sessionExpired" class="modalDialog">
      <div>
        <a href="#close" title="Close" class="close">X</a>
        <h3>Session Expired</h3>
        <p>Your session has timed out due to inactivity.</p>
        <p>Click OK to return to the login.</p>
          <div class="buttons">
            <button type="button" class="SubmitButton" value="" onClick="location.href='login.php'">OK</button>
          </div>
      </div>
    </div> <!-- end of sessionExpired -->

    <!-- Delete Device Confirmation -->
    <div id="DeleteSPOT" class="modalDialog">
      <div>
        <a href="#close" title="Close" class="close">X</a>
        <h3>Delete SPOT Device</h3>
        <p>Confirm delete ESN <? echo $esn ?>?</p>
        <p>Deleting this device will also delete all positions for this device from the database</p>
        <form name="deletespot" method="post" id="deletespot" action="<? echo $_SERVER['PHP_SELF'] ?>">
          <input type="hidden" name="esn" value="<? echo $esn ?>">
          <div class="buttons">
            <button type="submit" class="DeleteButton" value="" name="deletespot">Confirm?</button>
          </div>
        </form>
      </div>
    </div> <!-- end of DeleteSPOT -->

    <div id="DeleteHFRC" class="modalDialog">
      <div>
        <a href="#close" title="Close" class="close">X</a>
        <h3>Delete HF Radio Club Logger Device</h3>
        <p>Confirm delete selcal <? echo $selcal ?>?</p>
        <p>Deleting this device will also delete all positions for this device from the database</p>
        <form name="deletehfrc" method="post" id="deletehfrc" action="<? echo $_SERVER['PHP_SELF'] ?>">
          <input type="hidden" name="selcal" value="<? echo $selcal ?>">
          <div class="buttons">
            <button type="submit" class="DeleteButton" value="" name="deletehfrc">Confirm?</button>
          </div>
        </form>
      </div>
    </div> <!-- end of DeleteHFRC -->

  </body>
</html>
