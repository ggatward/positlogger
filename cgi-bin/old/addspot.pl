#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;

# Open the DB connection 
$dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";


my $q = new CGI;

# See if the login cookie has been set,
if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/); 

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "update") {
         &update_newspotdata($q);
      } else {
         &add_newspotdata($q); 
      }  
   } else {
      &add_newspotdata($q);
   } 

} else {
   print $q->header();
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

sub add_newspotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Start the HTML output
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Enter Details for new SPOT");

   print $q->p("So that this site can collect and process your SPOT trackers position reports, we need to know
                a few details about your device.");
   print $q->p("The ESN is the Electronic Serial Number, located inside the battery compartment of the SPOT");
   print $q->p("The Share Code is the unique portion of the Share URL from the SPOT website that identifies your share page.
When you view your share page, it will be the portion of the URL following the ?glId= as indicated in bold in the example below:
<br>https://share.findmespot.com/shared/faces/viewspots.jsp?glId=<b>1akDqMLTapNvjS8TE1ZhBQxuJybnN6q3A</b>");
   print $q->p("If your SPOT share page is private (password protected), enter the password - this will allow this site to collect your position reports.<br>If you don't have a password protected share page, leave the password blank.");

   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->start_table;
   print $q->Tr(
      $q->td('SPOT ESN:'),
      $q->td($q->textfield(-name => "newesn", -size => 10))
   );
   print $q->Tr(
      $q->td('Share Code:'),
      $q->td($q->textfield(-name => "sharecode", -size => 50))   
   );
   print $q->Tr(
      $q->td('Share Password:'),
      $q->td($q->textfield(-name => "feedpwd", -size => 20))
   );

   print $q->end_table;

   print $q->hidden(-name => 'action', -value => 'update');
   print $q->submit(-value => 'Add');
   print $q->end_form;

   print "<br><a href=\"select_spot.pl\">Cancel</a>";

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub update_newspotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   my $sharecode = $q->param('sharecode');
   my $feedpwd = $q->param('feedpwd');
   my $newesn = $q->param('newesn');

   # Retrieve the user's email address
   $equery="SELECT email,emconfirmed FROM siteusers WHERE userid='$userid'";
   $equery_handle = $dbconnect->prepare($equery);
   $equery_handle->execute();
   while (@erecords = $equery_handle->fetchrow_array()) {
      ($email,$emconfirmed) = @erecords;
   }

   # If the user has not confirmed their email address we can't proceed...
   if ($emconfirmed eq 0) {
      print $q->header();
      print $q->start_html(
         -title => 'Verify new SPOT',
         -style => {'src' => '../style.css'},
      );

      print $q->h2("ERROR");

      print $q->p("We do not have a verified email address for you!");
      print $q->p("Please verify your email address (re-enter your email address and submit) on the <a href=\"userdata.pl\">User Data</a> page.");
      print "<br><br><a href=\"usermenu.pl\">Back to user menu</a>";

      # Print the webpage footer
      &output_end($q);
      exit;
   }

   # Generate a random  4 digit authentication code between 0000 and 9999
   $code = int(rand(9999));

   $uquery="INSERT INTO spotusers 
                    SET esn='$newesn', sharecode='$sharecode', feedpwd='$feedpwd', userid='$userid', 
                        spottype='U', authcode='$code'";

   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();

   my $subject = "Subject: SPOTTOX Needs to verify your  SPOT share URL\n";
   my $sendmail = '/usr/sbin/sendmail -t';
   my $reply_to = "Reply-to: webmaster\@radiocorner.net\n";
   my $content_type = "Content-type: text/html; charset=iso-8859-1\n\n";
   my $content = qq ~
<p>In order to verify the link between your ESN and the feed code entered, please follow the following steps.</p>
<p>1. Login to your SPOT account and configure the "OK" message to read <b>"VERIFY $code"</b></p>
<p>2. Send an "OK" message</p>
<p>When the SPOTTOX system sees your OK message containing this code, the share URL has be verified and you will receive another email to let you know that you can continue to configure your device.</p>
<p></p>
<p>The ESN you entered was <b>$newesn</b></p>
<p>the share URL you entered was <b>$sharecode</b></p>
   ~;
   open(SENDMAIL, "| $sendmail") or die "Could not open $sendmail: $!";
   print SENDMAIL $reply_to, $subject, "To: $email\n", $content_type, $content;
   close(SENDMAIL);

   print $q->header();
   print $q->start_html(
      -title => 'Verify new SPOT',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Verify SPOT Feed URL");

   print $q->p("Thank You.");
   print $q->p("In order to verify the link between your ESN and the feed code entered, please follow the following steps.");
   print $q->p("1. Login to your SPOT account and configure the \"OK\" message to read <b>\"VERIFY $code\"</b>");
   print $q->p("2. Send an \"OK\" message");
   print $q->p("When this system sees your OK message containing this code, the ESN will be verified and you can continue to configure your device.");

   print "<br><br><a href=\"select_spot.pl\">Return to SPOT Selection</a>";

   # Print the webpage footer
   &output_end($q);

#   print "<html><head><meta http-equiv=\"refresh\" content=\"0;url=select_spot.pl\"></head></html>";
}

############################################################################################

# Outputs the HTML footer and end tags
sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

