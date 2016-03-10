#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;
use Email::Valid;

# Open the DB connection 
$dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";


my $q = new CGI;
print $q->header();

# See if the login cookie has been set, and read the ESN from that
if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/); 

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "edit") {
         &edit_userdata($q);
      } elsif ($q->param('action') eq "update") {
         &update_userdata($q);
      } 
   } else {
      &get_userdata($q);   
   } 

} else {
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->p("YOU ARE NOT LOGGED IN!");

   &output_end($q);
}

# Close the DB connection
$dbconnect->disconnect();

exit 0;

############################################################################

sub get_userdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Perform a DB query to find all data relating to the given ESN
   my @trecords;
   $tquery="SELECT username,email,emconfirmed FROM siteusers WHERE userid='$userid'";
   $tquery_handle = $dbconnect->prepare($tquery);
   $tquery_handle->execute();
   while (@trecords = $tquery_handle->fetchrow_array()) {
      ($username,$email,$emv) = @trecords;
   }

   # Start the HTML output
   print $q->start_html(
      -title => 'User Account Data',
      -style => {'src' => '../style.css'},
   );

   if ($userid) {
      print $q->h2("Account Details for UserID $userid");

      print $q->start_table;
      print $q->Tr(
         $q->td('Username:'),
         $q->td($username)
      );

      if ( $emv ne 1 ) { $verified="<i>(Unverified)</i>"; } else { $verified=""; }
      print $q->Tr(
         $q->td('e-mail Address:'),
         $q->td("$email  $verified")
      );

      print $q->end_table;

      print $q->start_form(
                    -name => 'main',
                    -method => 'POST',
            );
      
      print $q->hidden(-name => 'userid', -value => $userid);
      print $q->hidden(-name => 'action', -value => 'edit');
      print $q->submit(-value => 'Edit');
      print $q->end_form;

      print "<br><a href=\"usermenu.pl\">Back to user menu</a>";

   } else {
      print $q->h2("ERROR");
      print $q->p("USERID $userid has not been defined in the system");
   }

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub edit_userdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Perform a DB query to find all data relating to the given ESN
   my @trecords;
   $tquery="SELECT username,email FROM siteusers WHERE userid='$userid'";
   $tquery_handle = $dbconnect->prepare($tquery);
   $tquery_handle->execute();
   while (@trecords = $tquery_handle->fetchrow_array()) {
      ($username,$email) = @trecords;
   }

   # Start the HTML output
   print $q->start_html(
      -title => 'User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Edit Details for USERID $userid");

   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->start_table;
   print $q->Tr(
      $q->td('Username:'),
      $q->td($q->textfield(-name => "username", -size => 50, value => $username))   
   );
   print $q->Tr(
      $q->td('e-mail Address:'),
      $q->td($q->textfield(-name => "email", -size => 32, value => $email))
   );
   print $q->Tr(
      $q->td('Password:'),
      $q->td($q->password_field(-name => "sitepass1", -size => 20))
   );
   print $q->Tr(
      $q->td('Verify Password:'),
      $q->td($q->password_field(-name => "sitepass2", -size => 20))
   );



   print $q->end_table;

   print $q->hidden(-name => 'userid', -value => $userid);
   print $q->hidden(-name => 'action', -value => 'update');
   print $q->submit(-value => 'Update');
   print $q->end_form;

   print "<br><a href=\"userdata.pl\">Cancel</a>";

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub update_userdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   my $username = $q->param('username');
   my $email = $q->param('email');
   my $sitepass1 = $q->param('sitepass1');
   my $sitepass2 = $q->param('sitepass2');

   if ($sitepass1) {
      if ($sitepass1 ne $sitepass2) {
         print "<html><head><meta http-equiv=\"refresh\" content=\"3;url=userdata.pl\"></head>";
         print "<b>Passwords don't match</b></html>";
         exit;
      } else {
         # If the user changed thier password, update the DB here
         my $encpass = substr(crypt($sitepass1,substr($sitepass1,0,2)),2);
         $pquery="UPDATE siteusers SET sitepass='$encpass' WHERE userid='$userid'";
         $pquery_handle = $dbconnect->prepare($pquery);
         $pquery_handle->execute();
      }
   }

   # Verify the user entered a valid format email address
   unless(Email::Valid->address($email)) {
      print "<html><head><meta http-equiv=\"refresh\" content=\"3;url=userdata.pl\"></head>";
      print "<b>Invalid Email Address!</b></html>";
      exit;
   }
    
   # If the user has entered a NEW email address we need to verify it.
   my @erecords;
   my $equery="SELECT email FROM siteusers WHERE userid='$userid'";
   $equery_handle = $dbconnect->prepare($equery);   
   $equery_handle->execute();
   while (@erecords = $equery_handle->fetchrow_array()) {
      ($origemail) = @erecords; 
   }
   if ($email ne $origemail ) {
      my $subject = "Subject: SPOTTOX e-mail address confirmation\n";
      my $sendmail = '/usr/sbin/sendmail -t';
      my $reply_to = "Reply-to: webmaster\@radiocorner.net\n";
      my $content_type = "Content-type: text/html; charset=iso-8859-1\n\n";
      my $content = qq ~
<p>Your e-mail address has been updated in the SPOTTOX website. Click below to confirm your e-mail address.</p>
<p><a href='http://radiocorner.net/spotaprs/cgi-bin/confirm.cgi?email=$email'>Confirm Address</a></p>
      ~;
      open(SENDMAIL, "| $sendmail") or die "Could not open $sendmail: $!";
      print SENDMAIL $reply_to, $subject, "To: $email\n", $content_type, $content;
      close(SENDMAIL);

      $vquery = $dbconnect->prepare("UPDATE siteusers SET emconfirmed=0 WHERE userid='$userid'");
      $vquery->execute();
      
   }


   $uquery="UPDATE siteusers SET username='$username', email='$email'
                           WHERE userid='$userid'";

   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();

   print "<html><head><meta http-equiv=\"refresh\" content=\"0;url=userdata.pl\"></head></html>";
}

############################################################################################

# Outputs the HTML footer and end tags
sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

