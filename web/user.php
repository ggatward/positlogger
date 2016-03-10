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

    # Build the timezone dropdown list
    $timezoneList = timezoneList();

    # Section run when form is submitted
    $success=0;
    if(isset($_POST['submit'])) {
      reset_cookie_expiry();
 
      if($_POST['timezone'] != $user_tz) {
        $timezone = $_POST['timezone'];
        $sql = "UPDATE siteusers SET timezone='$timezone' WHERE username = '$username'";
        $result = $mysqli->query($sql);
        if(! $result) { die('Could not update data: ' . mysqli_error()); }
        $success=1;
        $_SESSION['timezone'] = $timezone;
        $_SESSION['tzoffset'] = tzname2num($timezone);
      }

      # See if the user entered a new password and that both fields match
      if($_POST['password1'] != "") {
        $pass1 = $_POST['password1'];
        $pass2 = $_POST['password2'];
        if($pass1 != $pass2) {
          $success=3;
        } else {
          if($username == "demo") {
            $sql = "UPDATE siteusers SET sitepass=(MD5('demo')) WHERE username = 'demo'";
          } else {
            $sql = "UPDATE siteusers SET sitepass=(MD5('$pass1')) WHERE username = '$username'";
          }
          $result = $mysqli->query($sql);
          if(! $result) { die('Could not update data: ' . mysqli_error()); }
          $success=1;
        }
      }
      # See if the user entered a new email address and verify both fields match
      if($_POST['email2'] != "") {
        $email1 = $_POST['email1'];
        $email2 = $_POST['email2'];
        if($email1 != $email2) {
          $success=2;
        } else {
          if($username == "demo") {
            $sql = "UPDATE siteusers SET email = 'demo@positlogger.net' WHERE username = 'demo'";
          } else {
            $sql = "UPDATE siteusers SET email = '$email1',emailverified='0' WHERE username = '$username'";
          }
          $result = $mysqli->query($sql);
          if(! $result) { die('Could not update data: ' . mysqli_error()); }
          $success=1;
          $email = $email1;
          # Send email to the new address for verification.
          $message = "<html><body>";
          $message .= "<p>Your e-mail address has been updated in the PositLogger website.</p>";
          $message .= "<p>Click below to confirm your e-mail address.</p>";
          $message .= "<p><a href='http://positlogger.net/confirm.php?email=$email1'>Confirm Address</a></p>";
          $message .= "</body></html>";
          $headers = "From: verify@positlogger.net\r\n";
          $headers .= "Reply-To: null@positlogger.net\r\n";
          $headers .= "MIME-Version: 1.0\r\n";
          $headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
          if ($username != "demo") {
            mail($email1, 'PositLogger Email Address Updated', $message, $headers);
          }
        }
      }
    }

    # Show the user thier current data
    $sql = "SELECT email,emailverified,timezone FROM siteusers WHERE username = '$username'";
    $result = $mysqli->query($sql);

    while($row = mysqli_fetch_array($result)) {
      $email = $row['email'];
      $verified = $row['emailverified'];
      $user_tz = $row['timezone'];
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
        <h3>User Details</h3>

      </div> <!-- end of sidebar -->

      <div id="content-menu">
        <ul class="nav-menu">
          <li><a href="main.php"><span>Map</span></a></li>
          <li class="selected"><a href="user.php"><span>User Details</span></a></li>
          <li><a href="devices.php"><span>My Devices</span></a></li>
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
            <div class="alert-box error"><span>error: </span>The email addresses entered did not match.</div>
          <? } elseif($success == 3) { ?>
            <div class="alert-box error"><span>error: </span>The passwords entered did not match.</div>
          <? } ?>
        </div> <!-- end of messagebar -->

        <div id="usertable" class="stdtable">
          <h3>Update User Details</h3>
          <form name="update" method="post" action="<? echo $_SERVER['PHP_SELF']; ?>">
            <table>
              <tr>
                <td>Email: </td>
                <td><input type="email" class="email" name="email1" required value="<? echo $email; ?>">
                  <? if($verified == 1) { ?>
                      <span style="color:green">Verified</span>
                  <? } elseif($verified == 0) { ?>
                      <span style="color:red">Unverified</span>
                  <? } ?>
                </td>
              </tr>
              <tr>
                <td>Confirm Email: </td>
                <td><input type="email" class="email" name="email2" placeholder="Confirm email address"></td>
              </tr>
              <tr>
                <td>New Password: </td>
                <td><input type="password" class="password" name="password1" placeholder="Enter new password"></td>
              </tr>
              <tr>
                <td>Confirm Password: </td>
                <td><input type="password" class="password" name="password2" placeholder="Confirm new password"></td>
              </tr>
              <tr>
                <td>Timezone</td>
                <td>
                  <select name="timezone">
                    <? foreach ($timezoneList as $value => $label) { 
                         if ($value == $user_tz) { ?>
                           <option value="<? echo $value ?>" selected="selected"><? echo $label ?></option>
                         <? } else { ?>
                           <option value="<? echo $value ?>"><? echo $label ?></option>
                         <? } 
                       } 
                    ?>
                  </select>
                </td> 
              </tr>
            </table>
            <button type="submit" class="SubmitButton" value="" name="submit">Update</button>
          </form>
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
