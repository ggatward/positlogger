#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI;
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;


my $q = new CGI;
print $q->header();

# Print the webpage headers
print $q->start_html(
   -title => 'SPOT User Data',
   -style => {'src' => '../style.css'},
);


# See if the login cookie has been set, and read the ESN from that
if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/);

   print $q->h2("SPOT Menu for Userid $userid");

   print("<a href=\"userdata.pl\">Update Account Details</a><br><br>");
   print("<a href=\"select_spot.pl\">Select SPOT</a><br><br>");
   print("<a href=\"logout.pl\">Logout</a><br>");

} else {
   print $q->p("YOU ARE NOT LOGGED IN!");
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

