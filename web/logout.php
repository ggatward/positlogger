<?php   
  session_start();  
  session_unset();     // unset $_SESSION variable for the run-time
  session_destroy();   // destroy session data in storage

  setcookie("LastActivity", "LastActivity", time()-3600, "/");
  $url = "index.php";  
  header ('Location: ' . $url);  
?>  
