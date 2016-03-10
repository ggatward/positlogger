<?php

// Include required MySQL configuration file and functions
require_once('config.inc.php');
require_once('functions.inc.php');
#include_once $_SERVER['DOCUMENT_ROOT'] .'/securimage/securimage.php';
require_once('../securimage/securimage.php');

// Start session
session_start();

  // Make sure that user submitted a username/password and username only consists of alphanumeric chars
  if ( (!isset($_POST['username'])) || (!isset($_POST['email1'])) OR (!ctype_alnum($_POST['username'])) ) {
    redirect('../register.php');
  }
 
  // Connect to database
  $mysqli = @new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE);

  // Check connection
  if (mysqli_connect_errno()) {
    printf("Unable to connect to database: %s", 
    mysqli_connect_error());
    exit();
  }

  // Initialize captcha
  $securimage = new Securimage();

  // Escape any unsafe characters before querying database
  $username = $mysqli->real_escape_string($_POST['username']);
  $email1 = $mysqli->real_escape_string($_POST['email1']);
  $email2 = $mysqli->real_escape_string($_POST['email2']);

  // Check for an existing username
  $sql = "SELECT * FROM siteusers WHERE username = '" . $username . "'";
  $result = $mysqli->query($sql);
  // If one row is returned, username already exists
  if (is_object($result) && $result->num_rows == 1) {
    redirect('../register.php?result=1');
  }

  // Check that the entered emails match
  if($_POST['email1'] != "") {
    $email1 = $_POST['email1'];
    $email2 = $_POST['email2'];
    if($email1 != $email2) {
      redirect('../register.php?result=2');
    } 
  }

  // Check captcha 
  if ($securimage->check($_POST['captcha_code']) == false) {
     redirect('../register.php?result=3');
  }



  // If we got this far, the details are good, so let's create a new account
  // Generate a random 32 character token to use for the activation verification:
  $token = substr(str_shuffle(md5(time())),0,32);

  // Generate an initial random password
  $pass = substr ( md5(uniqid(rand(),1)), 3, 10);
  $md5pass = md5($pass);


  $sql = "INSERT INTO siteusers (username,sitepass,email,token) VALUES ('$username','$md5pass','$email1','$token')";
  $result = $mysqli->query($sql);

  // Send an email to the user with the verification link.
  $message = "<html><body>";
  $message .= "<p>A new profile has been created for $username on the PositLogger website.</p>";
  $message .= "<p>In order to activate this profile, you will need to click on the link below</p>";
  $message .= "<p><a href='http://positlogger.net/confirm.php?token=$token'>http://positlogger.net/activate.php?token=$token</a></p>";
  $message .= "<p>Your initial password has been set to <b>$pass</b> - Please change it when you first login.</p>";
  $message .= "</body></html>";
  $headers = "From: verify@positlogger.net\r\n";
  $headers .= "Reply-To: null@positlogger.net\r\n";
  $headers .= "MIME-Version: 1.0\r\n";
  $headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
  mail($email1, 'PositLogger Profile Creation', $message, $headers);

  redirect('../login.php?login=newprof');






?>


