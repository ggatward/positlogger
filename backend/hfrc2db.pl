#!/usr/bin/perl
#
use DBD::mysql;
use DBI;

# Open the DB connection
$dbconnect = DBI->connect('DBI:mysql:PositLogger', 'spottox', 'Sp0TT0x')
                      || die "Could not connect to database: $DBI::errstr";


# Extract the needful from the incoming email
open(LOGFILE, ">>/usr/local/scripts/positlogger/log/hfrc2db.log");
print("\n===============================\n");
print LOGFILE ("\n===============================\n");

foreach $line (<STDIN>) {
   print LOGFILE "$line";

   if ($line =~ /Date:/) {
      ($tstamp) = ($line =~ m/Date: (.+)/);
 
      # $tstamp will be in the format "28 Jul 2013 07:57:17 -0000" 
      # Extract the values and build a standard timestamp string
      ($day,$month,$year,$hour,$minute,$second) = ($tstamp =~ m/(\d+) (\D\D\D) (\d\d\d\d) (\d\d):(\d\d):(\d\d)/); 

      # Convert the month name into the month number
      my %monthhash = ( Jan => "01", Feb => "02", Mar => "03", Apr => "04", May => "05", Jun => "06",
                        Jul => "07", Aug => "08", Sep => "09", Oct => "10", Nov => "11", Dec => "12");
      $monthix = $monthhash{$month};
      
      # Build the final timestamp
      $timestamp = $year."-".$monthix."-".$day."T".$hour.":".$minute.":".$second;
      print LOGFILE ("DEBUG DATE: $timestamp\n");

   }

   if ($line =~ /From:/) {
      if (($line =~ m/From: (\d\d\d\d)\@/) || ($line =~ m/From: (\d\d\d\d\d\d)\@/)) {
         ($from) = ($line =~ m/From: (.+?)\@/);
         # Convert 6 digit numbers back to 4 if they start with 00
         if ((substr($from, 0, 2) eq "00") && (length($from) eq 6)) {
            $from = substr($from, 2, 4);
         }
         print LOGFILE ("DEBUG FROM: $from\n");
      } else {
         print LOGFILE ("DEBUG FROM: $from\n-EXITING\n");
         exit;
      }
   }

   if ($line =~ /Subject:/) {
      ($lat,$lon) = ($line =~ m/\?cp=(.+)~(.+)\&lvl/);
      print LOGFILE ("DEBUG LAT: $lat\nDEBUG LON: $lon\n");
   }
}

close LOGFILE;

# Pass all the variables to the insertdb routine
&insertdb($from,$lat,$lon,$timestamp);
     
$dbconnect->disconnect();

###########################################################################################

sub insertdb {
  my ($selcal,$lat,$lon,$timestamp) = @_;

  # See if this record exists in the DB already
  my @seldata;
  $selquery = "SELECT timestamp FROM hfrcdata WHERE selcal='$selcal' AND timestamp='$timestamp'";
  $query_handle = $dbconnect->prepare($selquery);
  $query_handle->execute();
  
  # If there are no matches in the DB we need to proceed with the insert
  if ($query_handle->rows == 0) {
    print("New record: $selcal, $timestamp, $lat, $lon\n");
  
    # If the message contains special chars, escape them with a \
    $message =~ s/\'/\\\'/;
  
    my $query = "INSERT INTO hfrcdata (selcal,lat,lon,timestamp) VALUES
                        ('$selcal','$lat','$lon','$timestamp')";
    $query_handle = $dbconnect->prepare($query);
    $query_handle->execute();
  }
  $query_handle->finish();
}
  
