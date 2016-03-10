<?php

// Include required MySQL configuration file and functions
require_once('config.inc.php');
require_once('functions.inc.php');

// Start session
session_start();

// Check if user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] == true) {
  // If user is already logged in, redirect to main page
  redirect('../main.php');
} else {
  // Make sure that user submitted a username/password and username only consists of alphanumeric chars
  if ( (!isset($_POST['username'])) || (!isset($_POST['password'])) OR (!ctype_alnum($_POST['username'])) ) {
    redirect('../login.php');
  }
 
  // Check browser compatibility
  if(preg_match('/MSIE [4-9]/',$_SERVER['HTTP_USER_AGENT'])) {
    // if IE <= 9
    $unsupported = 1;
  } else {
    // Other browsers (Incl IE11+)
    $unsupported = 0;
  }

  // Connect to database
  $mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

  // Check connection
  if (mysqli_connect_errno()) {
    printf("Unable to connect to database: %s", 
    mysqli_connect_error());
    exit();
  }

  // Escape any unsafe characters before querying database
  $username = $mysqli->real_escape_string($_POST['username']);
  $password = $mysqli->real_escape_string($_POST['password']);

  $sql = "SELECT * FROM siteusers WHERE username = '" . $username . "' AND sitepass = '" . md5($password) . "'";
  $result = $mysqli->query($sql);

  while($row = mysqli_fetch_array($result)) {
    $activated = $row['activated'];
    $user_tz = $row['timezone'];
  }

  // If one row is returned, username and password are valid
  if (is_object($result) && $result->num_rows == 1) {
    if ($activated == "1") {
      // Set session variable for login status to true
      $_SESSION['logged_in'] = true;
      $_SESSION['username'] = $username;
      $_SESSION['timezone'] = $user_tz;
      $_SESSION['tzoffset'] = tzname2num($user_tz);
      reset_cookie_expiry();
      redirect('../main.php');
    } else {
      // The account exists but has not been activated yet
      redirect('../login.php?login=inactive');
    }
  } else {
    // If number of rows returned is not one, redirect back to login screen
    redirect('../login.php?login=invalid');
  }
}

?>
