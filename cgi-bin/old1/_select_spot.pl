#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production

use Spottox;

my $q = new CGI;

my $userid = check_cookie($q);
if ($userid eq "BAD") {
   print $q->p("YOU ARE NOT LOGGED IN!");
} else {
   &get_spotlist($q,$userid);   
} 

&output_end($q,$userid);

exit 0;

############################################################################

