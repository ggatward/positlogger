#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI;
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;


my $q = new CGI;

# Look at the input parameters
if ($q->param()) {
   # Figure out which action to perform based on the input params
   if ($q->param('action') eq "login") {
      &verify_login($q);
   } elsif ($q->param('action') eq "reset") {
      &reset_passwd($q);
   } elsif ($q->param('action') eq "forgot") {
      &forgot_passwd($q);
   }  
} else {
   # No parameters were passed - display the ESN form
   &get_login($q);
}


exit 0;

############################################################################

sub get_login {
   my ($q) = @_;

   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("SPOT User Login");
   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->start_table;
   print $q->Tr(
      $q->td('Username:'),
      $q->td($q->textfield(-name => "username", -size => 10))
   );
   print $q->Tr(
      $q->td('Password:'),
      $q->td($q->password_field(-name => "sitepass", -size => 10))
   );

   print $q->end_table;

   print $q->hidden(-name => 'action', -value => 'login');
   print $q->submit(-value => 'Login');
   print $q->end_form;

   print $q->p("<a href=\"login.pl?action=forgot\">Forgot Password</a>");

   # Print the webpage footer
   &output_end($q);

}

############################################################################

sub verify_login {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   my $username = $q->param('username');
   my $sitepass = $q->param('sitepass');
 

   # Open the DB connection 
   $dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";
    
   # Perform a DB query to find all data relating to the given ESN
   my @records;
   my $query="SELECT sitepass,userid FROM siteusers WHERE username='$username'";
   $query_handle = $dbconnect->prepare($query);
   $query_handle->execute();
   while (@records = $query_handle->fetchrow_array()) {
      ($sitepass_db,$userid) = @records;
   }

   # Encrypt the password given by the user so we can compare it against that in the DB
   my $encpass = substr(crypt($sitepass,substr($sitepass,0,2)),2);

   if (($sitepass) && ($encpass eq $sitepass_db)) {
      $cookie = $q->cookie(-name => 'SPOTTOX-U',
                           -value => "USERID=$userid",
                           -expires => '+30m',
                           -path => '/',
                          );
      print $q->header(-cookie => $cookie);

      print "<html><head><meta http-equiv=\"refresh\" content=\"0;url=usermenu.pl\"></head></html>";
      exit;

   } else {
      print $q->header();
      print $q->start_html(
         -title => 'SPOT User Data',
         -style => {'src' => '../style.css'},
      );

      print("Login Failure");
   }

   # Print the webpage footer
   &output_end($q);

   # Close the DB connection
   $dbconnect->disconnect();
}

############################################################################

sub forgot_passwd {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
      );

   print $q->h2("Reset Password");
   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->start_table;
   print $q->Tr(
      $q->td('Username:'),
      $q->td($q->textfield(-name => "username", -size => 10))
   );
   print $q->Tr(
      $q->td('Please enter your email address:'),
      $q->td($q->textfield(-name => "remail", -size => 40))
   );

   print $q->end_table;

   print $q->hidden(-name => 'action', -value => 'reset');
   print $q->submit(-value => 'Reset Password');
   print $q->end_form;

   &output_end($q);
}

############################################################################

sub reset_passwd {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   my $username = $q->param('username');
   my $remail = $q->param('remail');

   # Open the DB connection
   $dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";

   # Perform a DB query to find all data relating to the given ESN
   my @records;
   my $query="SELECT email,userid FROM siteusers WHERE username='$username'";
   $query_handle = $dbconnect->prepare($query);
   $query_handle->execute();
   while (@records = $query_handle->fetchrow_array()) {
      ($email,$userid) = @records;
   }

   if ($remail eq $email) {
      # Email for this user matches what we have on record - go ahead with reset

      # Generate a random password, encrypt it and update the database
      my @chars = ("A".."Z", "a".."z", "0".."9");
      my $newpass;
      $newpass .= $chars[rand @chars] for 1..8;
#      $newpass="abc123";

      my $encpass = substr(crypt($newpass,substr($newpass,0,2)),2);
      $pquery="UPDATE siteusers SET sitepass='$encpass' WHERE userid='$userid'";
      $pquery_handle = $dbconnect->prepare($pquery);
      $pquery_handle->execute();

      # Send an email to the user to tell them the new password
      my $subject = "Subject: SPOTTOX password reset\n";
      my $sendmail = '/usr/sbin/sendmail -t';
      my $reply_to = "Reply-to: webmaster\@radiocorner.net\n";
      my $content_type = "Content-type: text/html; charset=iso-8859-1\n\n";
      my $content = qq ~
<p>Your password for the SPOTTOX website has been reset, as requested via the password reset page.</p>
<p>Your new password is <b>$newpass</b></p>
<p>If you did not request this password reset, please contact the admin immediatley.</p>
      ~;
      open(SENDMAIL, "| $sendmail") or die "Could not open $sendmail: $!";
      print SENDMAIL $reply_to, $subject, "To: $email\n", $content_type, $content;
      close(SENDMAIL);

      print $q->header();
      print "<html><head><meta http-equiv=\"refresh\" content=\"5;url=../index.html\"></head>Password Reset - check your email</html>";
      exit;

   } else {
      print $q->header();
      print $q->start_html();

      print $q->h2("ERROR");
      print $q->p("Username or Email does not match.");

      &output_end($q);
   }
}

############################################################################

# Outputs the HTML footer and end tags
sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

