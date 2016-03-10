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
if ($q->cookie('SPOTTOX-ESN')) {
   $cookie = $q->cookie('SPOTTOX-ESN');
   ($esn) = ($cookie =~ m/ESN=(.*)/);
}

if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/); 

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "delete") {
         &delete_spotdata($q);
      } else {
         &verify($q); 
      }  
   } else {
      &verify($q);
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

sub verify {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Start the HTML output
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Delete SPOT Device");

   print $q->p("You are about to delete SPOT device with ESN $esn from your profile.");
   print $q->p("Are you sure?");

   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->hidden(-name => 'action', -value => 'delete');
   print $q->submit(-value => 'Delete');
   print $q->end_form;

   print "<br><a href=\"spotmenu.pl\">Cancel</a>";

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub delete_spotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   $uquery="DELETE FROM spotusers WHERE esn='$esn'";
   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();

   print $q->header();
   print $q->start_html(
      -title => 'Delete SPOT Device',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Delete SPOT Device");

   print $q->p("ESN $esn Deleted.");

   print "<br><br><a href=\"select_spot.pl\">Return to SPOT Selection</a>";

   # Print the webpage footer
   &output_end($q);

}

############################################################################################

# Outputs the HTML footer and end tags
sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

