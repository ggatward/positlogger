#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use Email::Valid;

use Spottox;



my $q = new CGI;
print $q->header();

   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

$userid = check_cookie($q);
if ($userid eq "BAD") {
   print $q->p("YOU ARE NOT LOGGED IN!");
} else {

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "edit") {
         &edit_userdata($q,$userid);
      } elsif ($q->param('action') eq "update") {
         &update_userdata($q,$userid);
      } 
   } else {
      &get_userdata($q,$userid);   
   } 
}

&output_end($q);

exit 0;

