#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;


my $q = new CGI;

if ($q->cookie('SPOTTOX-ESN')) {
   $cookie = $q->cookie('SPOTTOX-ESN');
   ($esn) = ($cookie =~ m/ESN=(.*)/);
}

# See if the login cookie has been set, and read the ESN from that
if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/); 

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "search") {
         &output_posits($q);
      } elsif ($q->param('action') eq "download") {
         &download_posits($q);
      }
   } else {
      &enter_dates($q);   
   }
} else {
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->p("YOU ARE NOT LOGGED IN!");

   &html_footer($q);
}

exit 0;

############################################################################

sub enter_dates {
   my ($q) = @_;

   print $q->header();
   print $q->start_html(-title => 'SPOT User Data',
                        -style => {'src' => '../style.css'},
                        -script => { -type => 'text/javascript',
                                     -src => '../datepicker.js'
                                   },
                        -head => Link { -rel => 'stylesheet',
                                        -href => '../datepicker.css'
                                   },
                    );
 
   print $q->h2("Position Search for ESN $esn");

   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->start_table;
   print $q->Tr(
      $q->td('From Date:'),
      $q->td('<input type="text" size=10 id="startdate" name="startdate" readonly onClick="GetDate(this);" />')
   );
   print $q->Tr(
      $q->td('To Date:'),
      $q->td('<input type="text" size=10 id="enddate" name="enddate" readonly onClick="GetDate(this);" />')
   );

   print $q->end_table;

   print $q->hidden(-name => 'action', -value => 'search');
   print $q->submit(-value => 'Search');
   print $q->end_form;

   print "<br><a href=\"spotmenu.pl\">Back to SPOT menu</a>";
   &html_footer;
}

############################################################################################

sub output_posits {
   my ($q) = @_;
   my $datefrom = $q->param('startdate');
   my $dateto = $q->param('enddate');

   # Set the top level directory for our temp files
   my $tmpdir = "/tmp";
   my $file = "spot$esn.kml";
   my $kmlheader = qq ~<?xml version=\"1.0" encoding=\"UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <name>SPOT Track</name>
    <description>SPOT Track for ESN $esn between $datefrom and $dateto</description>
    <Style>
      <LineStyle>
        <color>ff0000ff</color>
        <width>5</width>
      </LineStyle>
    </Style>
    <Style id="default">
      <LineStyle>
        <color>ff0000ff</color>
      </LineStyle>
    </Style>
    <Style id="hl">
      <IconStyle>
        <scale>1.2</scale>
      </IconStyle>
      <LineStyle>
        <color>ff0000ff</color>
      </LineStyle>
    </Style>
    <StyleMap id="SPOT0">
      <Pair>
        <key>normal</key>
	<styleUrl>#default</styleUrl>
      </Pair>
      <Pair>
        <key>highlight</key>
	<styleUrl>#hl</styleUrl>
      </Pair>
    </StyleMap>
    <Placemark>
      <styleUrl>#SPOT0</styleUrl>
      <LineString>
        <coordinates>~;

   open(OUTFILE,">$tmpdir/$file");
   print OUTFILE ($kmlheader);

   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Position Search results for ESN $esn");

   print $q->start_table;
   print $q->Tr(
      $q->td('<b>Timestamp</b>'),
      $q->td('<b>Latitude</b>'),
      $q->td('<b>Longitude</b>'),
      $q->td('<b>Altitude</b>')
   );

   # Open the DB connection 
   $dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";

   # Perform a DB query to find all data relating to the given ESN
   my @trecords;
   $tquery="SELECT lat,lon,alt,timestamp FROM spotdata WHERE mid='$esn' AND timestamp BETWEEN '$datefrom' AND '$dateto' 
             ORDER BY timestamp";
   $tquery_handle = $dbconnect->prepare($tquery);
   $tquery_handle->execute();
   while (@trecords = $tquery_handle->fetchrow_array()) {
      ($lat,$lon,$alt,$timestamp) = @trecords;
      print $q->Tr(
         $q->td($timestamp),
         $q->td($lat),
         $q->td($lon),
         $q->td($alt)
      );
   
      # Output the KML formatted line too
      print OUTFILE ("\n          $lon,$lat,$alt");
   }

   print $q->end_table;

   print "<br><a href=\"datesearch.pl?action=download&file=$file\">Download KML</a>";
   print "<br><a href=\"spotmenu.pl\">Back to SPOT menu</a>";
   &html_footer;

   # Close off the KML file
   my $kmlfooter = qq ~
        </coordinates>
      </LineString>
    </Placemark>
  </Document>
</kml>
   ~;
   print OUTFILE ($kmlfooter);
   close OUTFILE;

   # Close the DB connection
   $dbconnect->disconnect();

}

############################################################################################

sub download_posits {
   my ($q) = @_;

   $tmpdir="/tmp";
   my $file = $q->param('file');

   # Uncomment the next line only for debugging the script 
   #open(my $DLFILE, '<', "$path_to_files/$file") or die "Can't open file '$path_to_files/$file' : $!";

   # Comment the next line if you uncomment the above line 
   open(my $DLFILE, '<', "$tmpdir/$file") or return(0);
 
   # this prints the download headers with the file size included
   # so you get a progress bar in the dialog box that displays during file downloads. 
   print $q->header(-type            => 'application/x-download',
                    -attachment      => $file,
                    -Content_length  => -s "$tmpdir/$file",
   );
 
   binmode $DLFILE;
   print while <$DLFILE>;
   undef ($DLFILE);
   return(1);

}

############################################################################################

# Outputs the HTML footer and end tags
sub html_footer {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

