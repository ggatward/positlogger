#!/usr/bin/perl

# This script takes the latest SPOT positions from the database and transmits them via APRS
#
# Need to:
# SELECT * from spotdata where timestamp is <15 mins old and transmitted=0
#

use DBD::mysql;
use DBI;
use Time::localtime;
use DateTime;
use Socket;

open(LOGFILE, ">>/usr/local/scripts/positlogger/log/spot2aprs.log");
open(STDERR, ">>/usr/local/scripts/positlogger/log/spot2aprs.log");

# Open the DB connection 
$dbconnect = DBI->connect('DBI:mysql:PositLogger', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";

# Connect to server
my $aprsServer = 'aunz.aprs2.net';
#my $aprsServer = 'alilinux01.ali.cpqcorp.net';
my $port = '14580';

# Resolve server to IP address and set protocol
($d1, $d2, $d3, $d4, $rawserver) = gethostbyname($aprsServer);
my $serveraddr = pack("Sna4x8",2,$port,$rawserver);
my $prototype = getprotobyname('tcp');
socket(SOCKET,PF_INET, SOCK_STREAM,$prototype) || die("No Socket\n");

# Connect to the server and wait for the banner (blocking recv call)
connect(SOCKET, $serveraddr) || die("$!\n---------------\n");
recv(SOCKET, $msgin, 64, 0);
print LOGFILE ("$msgin");

# Send Login string and wait for response (blocking recv call)
$aprslogin = "user VK8GG-PL pass 23278 vers PositLogger 2.2";
$ret=&Transmit($aprslogin);
recv(SOCKET, $msgin, 64, 0);
print LOGFILE ("$msgin");

# Trap if an error occurs sending login string ($ret is undef if error condition)
unless ($ret) {
  $now = DateTime->now;
  print("$now - Failed to Login:  $aprslogin\n\n");
  print LOGFILE ("$now - Failed to Login:  $aprslogin\n\n");
}


# Get the data from the DB
my @records;
$query = "SELECT mid,lat,lon,alt,timestamp,message,type 
            FROM spotdata 
            WHERE timestamp > UTC_TIMESTAMP() - INTERVAL 600 MINUTE AND aprstx = '0' ORDER BY timestamp";
$query_handle = $dbconnect->prepare($query);
$query_handle->execute();

while (@records = $query_handle->fetchrow_array()) {
  ($mid,$lat,$lon,$alt,$timestamp,$message,$type) = @records;

  # We need to convert the timestamp into an APRS format timestamp
  $aprsdy=substr($timestamp, -11, 2);
  $aprshr=substr($timestamp, -8, 2);
  $aprsmin=substr($timestamp, -5, 2);
  $aprstime=$aprsdy.$aprshr.$aprsmin."z";
#print("APRSTIME = $aprstime\n");

  # In the case of an OBJECT we need to define an expiry time for that object
  my ($YY,$MM,$DD,$hh,$mm,$ss)=($timestamp =~ /(\d\d\d\d)-(\d\d)-(\d\d) (\d\d):(\d\d):(\d\d)/);
  my $tstamp = DateTime->new( year=>$YY,month=>$MM,day=>$DD,hour=>$hh,minute=>$mm,second=>$ss );
  $exptstamp = $tstamp->add( minutes => 40 );
  ($eYY,$eMM,$eDD,$ehh,$emm,$ess)=($exptstamp =~ /(\d\d\d\d)-(\d\d)-(\d\d)T(\d\d):(\d\d):(\d\d)/);
  $aprsexpire=$eDD.$ehh.$emm."z";
#print("APRSEXPIRE = $aprsexpire\n");


  # Now we need to convert the lat/lon into APRS format
  if ($lat < 0) { $ns="S"; } else { $ns="N"; }
  ($latd,$latm) = ($lat =~ m/(\d+?)\.(\d*)/);
  if ($latd <= 9) { $latd="0".$latd; }
  $latm=".".$latm; $latm=$latm*60;
  # If latm comes out as less than 10 we need to add a leading 0
  ($latm1,$latm2) = ($latm =~ m/(\d+?)\.(\d*)/);
  if ($latm1 <= 9) { $latm1="0".$latm1; }
  $latm=$latm1.".".$latm2;
  # Pad $latm with trailing zeros and then trim back to 2 decimal places
  $latm=$latm."0000";
  $latm=substr($latm,0,5);
  $aprslat=$latd.$latm.$ns;
#print("APRSLAT = $aprslat\n");

  if ($lon lt 0) { $ew="W"; } else { $ew="E"; }
  ($lond,$lonm) = ($lon =~ m/(\d+?)\.(\d*)/);
  if ($lond <= 9) { $lond="00".$lond; }
  if (($lond >= 10) && ($lond <= 99)) { $lond="0".$lond; }
  $lonm=".".$lonm; $lonm=$lonm*60;
  # If lonm comes out as less than 10 we need to add a leading 0
  ($lonm1,$lonm2) = ($lonm =~ m/(\d+?)\.(\d*)/);
  if ($lonm1 <= 9) { $lonm1="0".$lonm1; }
  $lonm=$lonm1.".".$lonm2;
  # Pad $lonm with trailing zeros and then trim back to 2 decimal places
  $lonm=$lonm."0000";
  $lonm=substr($lonm,0,5);
  $aprslon=$lond.$lonm.$ew;
#print("APRSLON = $aprslon\n");


  # Deal with the Altitude (APRS Format is /A=xxxxxx in feet)
  $alt=$alt."00000";
  $alt=substr($alt,0,6);
  $aprsalt="/A=".$alt;
#print("APRSALT = $aprsalt\n");


  # Associate the ESN of this SPOT with the APRS parameters defined by the owner
  my @urecords;
  $uquery="SELECT aprscall,aprstype,aprssym,aprsmsg,aprsobjname FROM spotusers WHERE esn='$mid' AND aprsenable='1'";
  $uquery_handle = $dbconnect->prepare($uquery);
  $uquery_handle->execute();
  while (@urecords = $uquery_handle->fetchrow_array()) {
    ($aprscall,$aprstype,$symbolname,$aprsmsg,$aprsobj) = @urecords;
  }

  # Lookup table to convert plain text icon (symbolname) name into APRS symbol chars
  my %symhash = ( "4WD" => "/j", Balloon => "/O", Boat => "/s", Canoe => "/C", Car => "/>", Helicopter => "/X",
                  Horse => "/e", Motorbike => "/<", Person => "/[", Plane => "/^", Pushbike => "/b", Train => "/=",
                  Tractor => "/F", Truck => "/u", Van => "/v", Yacht => "/Y"
                );
  $symbol = $symhash{$symbolname};


  # Associate the type of message with the correct symbol
  if ($type eq "EMERGENCY") {
    $symbol="\!";
  } 

  # Split the symbol into the seperate characters needed in the final string
  $syma=substr($symbol,0,1);
  $symb=substr($symbol,1,1);


  # Build and Transmit the APRS format message (POSition or OBJect)
  if ($aprstype eq "POS") {
    $aprs_header = uc($aprscall).">APZ013:/".$aprstime;
    $aprs_msg = $aprs_header.$aprslat.$syma.$aprslon.$symb.$aprsalt." ".$aprsmsg;
  } else {
    # We need to pad the object name to 9 chars using trailing spaces
    $objname=uc($aprsobj)."        ";
    $objname=substr($objname,0,9);
    $aprs_header = "VK8GG>APZ013:;".$objname."*".$aprsexpire;
    $aprs_msg = $aprs_header.$aprslat.$syma.$aprslon.$symb.$aprsmsg;
  }

  $ret=&Transmit($aprs_msg);

  # If $ret is undef the transmit failed - don't update the DB so we can retry.
  if ($ret) {
    $updquery="UPDATE spotdata SET aprstx='1' WHERE mid='$mid' AND lat='$lat' AND lon='$lon' AND timestamp='$timestamp'";
    $updquery_handle = $dbconnect->prepare($updquery);
    $updquery_handle->execute();
  } else {
    $now = DateTime->now;
    print("$now - Failed to send:  $aprs_msg\n\n");
    print LOGFILE ("$now - Failed to send:  $aprs_msg\n\n");
  }  
  sleep 5;

}

# Close the DB connection and the APRS-IS stream
$dbconnect->disconnect();
close(SOCKET);
print LOGFILE ("---------------\n");
close LOGFILE;

##############################################################
# Send the packet to APRS-IS
#
sub Transmit
{
  my $beacon = $_[0];
  # Send  to the Internet...
  print LOGFILE ("$beacon\n");
  send SOCKET, "$beacon\n" , 0 , $serveraddr;
}

