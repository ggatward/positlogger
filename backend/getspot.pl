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
  $query = "SELECT sharecode,feedpwd FROM spotusers";
  $query_handle = $dbconnect->prepare($query);
  $query_handle->execute();

  while (@records = $query_handle->fetchrow_array()) {
    my ($url,$feedpass) = @records;
    if ($url) {
      if ($feedpass) {
        $url=$url."/message.xml?feedPassword=".$feedpass;
      } else {
        $url=$url."/message.xml";
      }
      push(@feedurls,$url);
    }
  }

  # Build a list of the actual URL's to scrape
  foreach $feed_id (@feedurls) {
    my $spoturl = "https://api.findmespot.com/spot-main-web/consumer/rest-api/2.0/public/feed/$feed_id";
    push(@urllist,$spoturl);
  }
}

#########################################################################
# Here we decode the various XML elements and assign a 'tag' to each one we are interested in for further processing
#
sub handle_start_tags {
    my( $expat, $element, %attrs ) = @_;

    # ask the expat object about our position
    my $line = $expat->current_line;
 
    if ($element eq "messengerId") {
      $tag = "messenger_id";
    }
    if ($element eq "messengerName") {
      $tag = "messenger_name";
    }
    if ($element eq "messageType") {
      $tag = "message_type";
    }
    if ($element eq "latitude") {
      $tag = "latitude";
    }
    if ($element eq "longitude") {
      $tag = "longitude";
    }
    if ($element eq "altitude") {
      $tag = "altitude";
    }
    if ($element eq "showCustomMsg") {
      $tag = "custom_msg";
    }
    if ($element eq "messageContent") {
      $tag = "message";
    }
    if ($element eq "dateTime") {
      $tag = "timestamp";
    }
    if ($element eq "hidden") {
      $tag = "hidden";
    }

}

######################################################################
# This routine handles the XML end tags and performs actions when they are encountered.
#
sub handle_end_tags {
    my( $expat, $element ) = @_;

    # Clear the tag variable after each element
    $tag = ();
  
    # The end of each posit report is bound by </message> so this is the element we key off of for the DB insert
    if ($element eq "message") {
      # Pass all the variables to the insertdb routine
      &insertdb($messenger_id,$messenger_name,$message_type,$latitude,$longitude,$altitude,$timestamp,$custom_msg,$hidden,$msgcontent);

      # Clear all vars for the next block
      $messenger_id = $messenger_name = $message_type = $latitude = $longitude = $altitude = $timestamp = undef;
      $custom_msg = $hidden = $msgcontent = undef;

    }

}

######################################################################
# Once we have our various elements identified we process the data contained here
#
sub handle_data {
    my( $expat, $data ) = @_;
   
    # Associate the variables with the data for each needed tag
    if ($tag eq "messenger_id") { 
      $messenger_id = $data;
    }

    if ($tag eq "messenger_name") {
      $messenger_name = $data;
    }

    if ($tag eq "message_type") {
      $message_type = $data;
    }

    if ($tag eq "latitude") {
      $latitude = $data;
    }

    if ($tag eq "longitude") {
      $longitude = $data;
    }

    if ($tag eq "timestamp") {
      $timestamp = $data;
    }

    if ($tag eq "altitude") {
      $altitude = $data;
    }

    if ($tag eq "custom_msg") {
      $custom_msg = $data;
    }

    if ($tag eq "message") {
      $msgcontent = $data;
    }

    if ($tag eq "hidden") {
      $hidden = $data;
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
  my ($mid,$mname,$type,$lat,$lon,$alt,$timestamp,$showcustom,$hidden,$message) = @_;

  # See if this record exists in the DB already
  my @seldata;
  $selquery = "SELECT timestamp,type FROM spotdata WHERE mid='$mid' AND timestamp='$timestamp' AND type='$type'";
  $query_handle = $dbconnect->prepare($selquery);
  $query_handle->execute();

  # If there are no matches in the DB we need to proceed with the insert
  if ($query_handle->rows == 0) {
    print("New record: $mid, $type, $timestamp, $lat, $lon\n");

    # If the message contains special chars, escape them with a \
    $message =~ s/\'/\\\'/;

    my $query = "INSERT INTO spotdata (mid,mname,type,lat,lon,alt,timestamp,showcustom,hidden,message) VALUES
                 ('$mid','$mname','$type','$lat','$lon','$alt','$timestamp','$showcustom','$hidden','$message')";
    $query_handle = $dbconnect->prepare($query);
    $query_handle->execute();

  }


}
