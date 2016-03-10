#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI;
use CGI::Carp qw(fatalsToBrowser); #Remove in production

my $q = new CGI;

# See if the login cookie has been set, and read the ESN from that
if ($q->cookie('SPOTTOX-ESN')) {
   $cookie = $q->cookie('SPOTTOX-ESN');
   ($esn) = ($cookie =~ m/ESN=(.*)/);
}

if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/);

   # Destroy the cookie
   my $c1 = $q->cookie(-name => 'SPOTTOX-U', -value => "USERID=$userid", -expires => '-1d', -path => '/');
   my $c2 = $q->cookie(-name => 'SPOTTOX-ESN', -value => "ESN=$esn", -expires => '-1d', -path => '/'); 
                 
   print $q->header(-type => "text/html", -cookie => [ $c1, $c2 ]);
   print $q->p("Logged out");
   

} else {
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->p("YOU ARE NOT LOGGED IN!");
 
   print $q->end_html;

}

print "<html><head><meta http-equiv=\"refresh\" content=\"0;url=..\"></head></html>";

exit;
