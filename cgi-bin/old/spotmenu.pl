#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI;
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;


my $q = new CGI;


# See if the login cookie has been set, and read the ESN from that
if ($q->cookie('SPOTTOX-ESN')) {
   $cookie = $q->cookie('SPOTTOX-ESN');
   ($c_esn) = ($cookie =~ m/ESN=(.*)/);
}

if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/);

   my $esn = $q->param('esnchoice');
   my $setcookie = $q->param('setcookie');

   if ($setcookie eq 1) {
      # Set a new cookie containing the selected ESN
      $esncookie = $q->cookie(-name => 'SPOTTOX-ESN',
                           -value => "ESN=$esn",
                           -expires => '+30m',
                           -path => '/',
                          );
   } else {
      $esn = $c_esn;
   }

   print $q->header(-cookie => $esncookie);
   print $q->start_html(
      -title => 'SPOT Menu',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("SPOT Menu for ESN $esn");

   print("<a href=\"spotdata.pl\">Update SPOT Details</a><br><br>");
   print("<a href=\"datesearch.pl\">Search for SPOT posits</a><br><br>");
   print("<a href=\"deletespot.pl\">Delete this SPOT device</a><br><br>");
   print("<a href=\"select_spot.pl\">Return to SPOT Selection</a><br>");

} else {
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->p("YOU ARE NOT LOGGED IN!");

   &output_end($q);
}

# Print the webpage footer
&output_end($q);

exit 0;

############################################################################

sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

