#!/usr/bin/perl

# This script checks the spotdata table for VERIFY OK messages to complete SPOT self-registration
#
# Need to:
# SELECT * from spotdata where timestamp is <15 mins old and transmitted=0
#

use DBD::mysql;
use DBI;


# Open the DB connection 
$dbconnect = DBI->connect('DBI:mysql:PositLogger', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";

# Get the data from the DB
my @records;
$query = "SELECT spotusers.esn, spotusers.authcode, siteusers.email 
            FROM spotusers, siteusers 
           WHERE spotusers.userid = siteusers.userid
             AND spotusers.verified='0'";
$query_handle = $dbconnect->prepare($query);
$query_handle->execute();

while (@records = $query_handle->fetchrow_array()) {
   ($esn,$authcode,$email) = @records;

   #print("DEBUG: $esn,$authcode,$email\n");

   # Look up OK messages from this SPOT
   my @mresults;
   $mquery = "SELECT message FROM spotdata WHERE mid='$esn' AND type='OK'";
   $mquery_handle = $dbconnect->prepare($mquery);
   $mquery_handle->execute();
   while (@mrecords = $mquery_handle->fetchrow_array()) {
      ($message) = @mrecords;
      
      # Check if this message matches the expected authcode
      if ($message =~ m/VERIFY $authcode/i) {
         # We have a match! Update the DB and inform the user
         $uquery = "UPDATE spotusers SET verified='1' WHERE esn='$esn'";
         $uquery_handle = $dbconnect->prepare($uquery);
         $uquery_handle->execute();

         my $subject = "Subject: PositLogger has verified your SPOT share URL\n";
         my $sendmail = '/usr/sbin/sendmail -t';
         my $mailfrom = "From: verify\@positlogger.net\n";
         my $reply_to = "Reply-to: null\@positlogger.net\n";
         my $content_type = "Content-type: text/html; charset=iso-8859-1\n\n";
         my $content = qq ~
<p>The correct authentication code has been recieved as an OK message from your SPOT with ESN=$esn.</p>
<p>You may now login to the PositLogger site and configure your preferences for this device.</p>
<p>You can also now reset your "OK" message to whatever you like on the SPOT website.</p>
<p><a href='http://positlogger.net'>Login to PositLogger</a></p>
         ~;
         open(SENDMAIL, "| $sendmail") or die "Could not open $sendmail: $!";
         print SENDMAIL $mailfrom, $reply_to, $subject, "To: $email\n", $content_type, $content;
         close(SENDMAIL);

      }
   }
}

# Close the DB connection
$dbconnect->disconnect();
