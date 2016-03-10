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
    $user_tz = $_SESSION['timezone'];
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

    # Total users
    $sql = "SELECT * FROM siteusers";
    $result = $mysqli->query($sql);
    $usercount = $result->num_rows;

    # SPOT data
    $sql = "SELECT * FROM spotusers WHERE NOT esn='2-9999999'";
    $result = $mysqli->query($sql);
    $spotcount = $result->num_rows;

    $sql = "SELECT * FROM spotdata WHERE NOT mid='2-9999999'";
    $result = $mysqli->query($sql);
    $spotposcount = $result->num_rows;

    $spottype = array();
    $sql = "SELECT DISTINCT type FROM spotdata ORDER BY type";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $stype = $row['type'];
      $spottype[] = $stype;
    }



    # HFRC data
    $sql = "SELECT * FROM hfrcusers WHERE NOT selcal='1234'";
    $result = $mysqli->query($sql);
    $hfrccount = $result->num_rows;

    $sql = "SELECT * FROM hfrcdata WHERE NOT selcal='1234'";
    $result = $mysqli->query($sql);
    $hfrcposcount = $result->num_rows;

    $hfrcbase = array();
    $sql = "SELECT DISTINCT base FROM hfrcdata ORDER BY base";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $hbase = $row['base'];
      $hfrcbase[] = $hbase;
    }

    $hfrcchan = array();
    $sql = "SELECT DISTINCT channel FROM hfrcdata ORDER BY channel";
    $result = $mysqli->query($sql);
    while($row = mysqli_fetch_array($result)) {
      $hchan = $row['channel'];
      $hfrcchan[] = $hchan;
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
    <script src="scripts/jquery-1.9.1.js"></script>
    <script src="scripts/jquery-ui-1.10.3.custom.js"></script>
    <script src="scripts/positlogger-cookies.js"></script>
    <script src="scripts/positlogger-misc.js"></script>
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
        <h3>Site Statistics</h3>

      </div> <!-- end of sidebar -->

      <div id="content-menu">
        <ul class="nav-menu">
          <li><a href="main.php"><span>Map</span></a></li>
          <li><a href="user.php"><span>User Details</span></a></li>
          <li><a href="devices.php"><span>My Devices</span></a></li>
          <li><a href="faq.php"><span>FAQ</span></a></li>
          <li class="selected"><a href="stats.php"><span>Site Statistics</span></a></li>
          <li><a href="logout.php"><span>Logout</span></a></li>
        </ul>
        <span class="username"><? echo $username; ?></span>
      </div>

      <div id="content">

        <div id="statstable" class="stdtable">
          <h3>PositLogger System Statistics</h3>
          <table>
            <tr>
              <td><b><font color="green">Number of PositLogger users:</font></b></td>
              <td><b><font color="green"><? echo $usercount; ?></font></b></td>
            </tr>
          </table>

          <table>
            <tr>
              <td><b><font color="red">Total SPOT devices:</font></b></td>
              <td><b><font color="red"><? echo $spotcount; ?></font></b></td>
            </tr>
            <? foreach($spottype as $stype) {
                 $stypequery = "SELECT * from spotdata WHERE type='$stype' AND NOT mid='2-9999999'";
                 $result = $mysqli->query($stypequery);
                 $scount = $result->num_rows;
                 echo "<tr><td>&nbsp;&nbsp;Number of $stype messages</td><td>$scount</td></tr>";
               }
            ?>
            <tr>
              <td><b>Total Number of SPOT messages</b></td>
              <td><b><? echo $spotposcount; ?></b></td>
            </tr>
          </table>

          <table>
            <tr>
              <td><b><font color="red">Total HFRC registrations:</font></b></td>
              <td><b><font color="red"><? echo $hfrccount; ?></font></b></td>
            </tr>
            <? foreach($hfrcbase as $hbase) {
                 foreach($hfrcchan as $hchan) {
                   $hchanquery = "SELECT * from hfrcdata WHERE base='$hbase' AND channel='$hchan' AND NOT selcal='1234'";
                   $result = $mysqli->query($hchanquery);
                   $hcount = $result->num_rows;
                   echo "<tr><td>&nbsp;&nbsp;Posits via $hbase Ch $hchan</td><td>$hcount</td></tr>";
                 }
               }
            ?>
            <tr>
              <td><b>Total Number of HFRC positions</b></td>
              <td><b><? echo $hfrcposcount; ?></b></td>
            </tr>
          </table>

        </div> <!-- end of usertable -->

      </div> <!-- end of content -->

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

  </body>
</html>
