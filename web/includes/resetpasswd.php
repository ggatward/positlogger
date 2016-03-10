<?php

// Include required MySQL configuration file and functions
require_once('config.inc.php');
require_once('functions.inc.php');

// Start session
session_start();

// Make sure that user submitted a username/password and username only consists of alphanumeric chars
if ( (!isset($_POST['username'])) || (!isset($_POST['email'])) OR (!ctype_alnum($_POST['username'])) ) {
    redirect('../login.php');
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
$email = $mysqli->real_escape_string($_POST['email']);

$sql = "SELECT * FROM siteusers WHERE username = '" . $username . "' AND email = '" . $email . "'";
$result = $mysqli->query($sql);

// If one row is returned, username and password are valid
if (is_object($result) && $result->num_rows == 1) {
    // Credentials match - proceed with password reset
    $pass = substr ( md5(uniqid(rand(),1)), 3, 10);
    if($username == "demo") {
      $sql = "UPDATE siteusers SET sitepass=(MD5('demo')) WHERE username = '$username'";
    } else {
      $sql = "UPDATE siteusers SET sitepass=(MD5('$pass')) WHERE username = '$username'";
    }
    $result = $mysqli->query($sql);
    if(! $result) { die('Could not update data: ' . mysqli_error()); }
    
    # Send email to the new address for verification.
    $message = "<html><body>";
    $message .= "<p>Your password for the PositLogger website has been reset.</p>";
    $message .= "<p>Your new password is: <b>$pass</b></p>";
    $message .= "<p>Please <a href='http://positlogger.net'>Login</a> to the site and change your password.</p>";
    $message .= "</body></html>";
    $headers = "From: verify@positlogger.net\r\n";
    $headers .= "Reply-To: null@positlogger.net\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
    if($username != "demo") {
      mail($email, 'PositLogger Password Reset', $message, $headers);
    }

    redirect('../login.php?login=reset');
} else {
    // Username / Email does not match
    redirect('../reset.php?bad=1');
}


?>
