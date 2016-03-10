#!/usr/bin/perl

# import packages
use XML::RSS;
use XML::Parser;
use LWP::Simple;
use LWP::UserAgent;
use Crypt::SSLeay;
use DBD::mysql;
use DBI;

# Open the DB connection
$dbconnect = DBI->connect('DBI:mysql:PositLogger', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";

# Read DB to build the list of sharecodes we need to scrape
&geturls;

my $ua = new LWP::UserAgent;

# Loop through each URL and process the XML data
foreach $url (@urllist) {
  chomp($url);
  my $res=$ua->get($url) || die "Cannot open URL" unless defined $xmlurl;
  my $xmlurl=$res->content;

  # Set up and execute the parsing of the XML feed
  my $parser = new XML::Parser ;
  $parser->setHandlers(      Start => \&handle_start_tags,
                             End => \&handle_end_tags,
  			     Char => \&handle_data);
  $parser->parse($xmlurl);

}

# Actions to be executed after entire XML feed has been processed
&endfeed;


######################################################################
# Module-Specific Subroutines
######################################################################

# This sub looks at our 'spotusers' table and builds a list of URLs to scrape 
# We also check if the user has defined a password on thier feed and pass it along as well.
#
sub geturls() {
  my @records;
  $query = "SELECT member FROM hfrcusers";
  $query_handle = $dbconnect->prepare($query);
  $query_handle->execute();

  while (@records = $query_handle->fetchrow_array()) {
    my ($member) = @records;
    if ($member) {
      push(@feedurls,$member);
    }
  }

  # Build a list of the actual URL's to scrape
  foreach $member (@feedurls) {
    my $hfrcurl = "http://members.hfradioclub.com.au/rss.php?feed=posit&limit=1000&days=920&membernumber=$member";
    push(@urllist,$hfrcurl);
  }
}

#########################################################################
# Here we decode the various XML elements and assign a 'tag' to each one we are interested in for further processing
#
sub handle_start_tags {
    my( $expat, $element, %attrs ) = @_;

    # ask the expat object about our position
    my $line = $expat->current_line;
 
    if ($element eq "dbdate") {
      $tag = "dbdate";
    }
    if ($element eq "selcall") {
      $tag = "selcall";
    }
    if ($element eq "base") {
      $tag = "base";
    }
    if ($element eq "channel") {
      $tag = "channel";
    }
    if ($element eq "lat") {
      $tag = "lat";
    }
    if ($element eq "lon") {
      $tag = "lon";
    }
}

######################################################################
# This routine handles the XML end tags and performs actions when they are encountered.
#
sub handle_end_tags {
    my( $expat, $element ) = @_;

    # Clear the tag variable after each element
    $tag = ();
  
    # The end of each posit report is bound by </item> so this is the element we key off of for the DB insert
    if ($element eq "item") {
      # Pass all the variables to the insertdb routine
      &insertdb($selcal,$lat,$lon,$timestamp,$base,$channel);

      # Clear all vars for the next block
      $timestamp = $selcal = $base = $channel = $latitude = $longitude = undef;

    }

}

######################################################################
# Once we have our various elements identified we process the data contained here
#
sub handle_data {
    my( $expat, $data ) = @_;
   
    # Associate the variables with the data for each needed tag
    if ($tag eq "dbdate") { 
      $timestamp = $data;
    }

    if ($tag eq "selcall") {
      $selcal = $data;
    }

    if ($tag eq "base") {
      $base = $data;
    }

    if ($tag eq "channel") {
      $channel = $data;
    }

    if ($tag eq "lat") {
      $lat = $data;
    }

    if ($tag eq "lon") {
      $lon = $data;
    }

    # print("DEBUG: $data\n");
}

########################################################################
# Default actions if nothing else matches
#
sub default {
       my( $parseinst, $data ) = @_;
       # you could do something here
}

########################################################################
# Once we have completed all XML containers and hit the end of the feed, we can perform additional tasks here
#
sub endfeed {
#   print "Endfeed routione\n";
}


sub insertdb {
  my ($selcal,$lat,$lon,$timestamp,$base,$channel) = @_;

  # See if this record exists in the DB already
  my @seldata;
  $selquery = "SELECT timestamp,lat,lon FROM hfrcdata WHERE selcal='$selcal' AND timestamp='$timestamp' AND base=''";
  $query_handle = $dbconnect->prepare($selquery);
  $query_handle->execute();

  # If there is a match in the DB we need to populate the missing data
  if ($query_handle->rows == 1) {
    print("Update record: $selcal, $timestamp, $lat, $lon, $base, $channel\n");

    my $query = "UPDATE hfrcdata SET base='$base', channel='$channel' 
                   WHERE (selcal='$selcal' AND timestamp='$timestamp')";
print("$query\n\n");
    $query_handle = $dbconnect->prepare($query);
    $query_handle->execute();

  }


}
