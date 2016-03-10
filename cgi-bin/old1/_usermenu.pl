#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI;
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;


#use lib '../lib';
use Spottox;


my $q = new CGI;
print $q->header();

# Print the webpage headers
print $q->start_html(
   -title => 'SPOT User Data',
   -style => {'src' => '../style.css'},
);

my $userid = check_cookie($q);
if ($userid eq "BAD") {
   print $q->p("YOU ARE NOT LOGGED IN!");
} else {
   print $q->h2("SPOT Menu for Userid $userid");
   print("<a href=\"userdata.pl\">Update Account Details</a><br><br>");
   print("<a href=\"select_spot.pl\">Select SPOT</a><br><br>");
   print("<a href=\"logout.pl\">Logout</a><br>");
}

# Print the webpage footer
&output_end($q);

exit 0;
