#!/usr/bin/perl
#
# Reference: http://perlmeme.org/tutorials/cgi_form.html
#

use CGI qw(:standard);
use CGI::Carp qw(fatalsToBrowser); #Remove in production
use DBD::mysql;
use DBI;

# Open the DB connection 
$dbconnect = DBI->connect('DBI:mysql:SPOTTOX', 'spottox', 'Sp0TT0x')
                        || die "Could not connect to database: $DBI::errstr";


my $q = new CGI;

# See if the login cookie has been set,
if ($q->cookie('SPOTTOX-ESN')) {
   $cookie = $q->cookie('SPOTTOX-ESN');
   ($esn) = ($cookie =~ m/ESN=(.*)/);
}
if ($q->cookie('SPOTTOX-U')) {
   $cookie = $q->cookie('SPOTTOX-U');
   ($userid) = ($cookie =~ m/USERID=(.*)/); 

   # Look at the input parameters
   if ($q->param()) {
      # Figure out which action to perform based on the input params
      if ($q->param('action') eq "edit") {
         &edit_spotdata($q);
      } elsif ($q->param('action') eq "update") {
         &update_spotdata($q);
      } else {
         &view_spotdata($q); 
      }  
   } else {
      &view_spotdata($q);
   } 

} else {
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->p("YOU ARE NOT LOGGED IN!");

   &output_end($q);
}

# Close the DB connection
$dbconnect->disconnect();

exit 0;

############################################################################

sub view_spotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Perform a DB query to find all data relating to the given ESN
   my @trecords;
   $tquery="SELECT spottype FROM spotusers WHERE esn='$esn'";
   $tquery_handle = $dbconnect->prepare($tquery);
   $tquery_handle->execute();
   while (@trecords = $tquery_handle->fetchrow_array()) {
      ($spottype) = @trecords;
   }

   if ($spottype eq "U") { $uquery="SELECT sharecode,feedpwd FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 0) { $uquery="SELECT sharecode,feedpwd,spotname FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 1) { $uquery="SELECT sharecode,feedpwd,aprscall,aprstype,aprssymtk,aprssymok FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 2) { $uquery="SELECT sharecode,feedpwd,spotname FROM spotusers WHERE esn='$esn'"; }

   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();
   while (@urecords = $uquery_handle->fetchrow_array()) {
      if ($spottype eq "U") { ($sharecode,$feedpwd) = @urecords; }
      if ($spottype eq 0) { ($sharecode,$feedpwd,$spotname) = @urecords; }
      if ($spottype eq 1) { ($sharecode,$feedpwd,$aprscall,$aprstype,$aprssymtk,$aprssymok) = @urecords; }
      if ($spottype eq 2) { ($sharecode,$feedpwd,$spotname) = @urecords; }
   }

   $outputmode="Unverified Share URL" if ($spottype eq "U");
   $outputmode="None" if ($spottype eq 0);
   $outputmode="APRS" if ($spottype eq 1);
   $outputmode="Aviation" if ($spottype eq 2);

   # Start the HTML output
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("View Details for SPOT ESN $esn");

   print $q->p("Output Mode: $outputmode");

   print $q->start_table;
   print $q->Tr(
      $q->td('Share Code:'),
      $q->td($sharecode)   
   );
   print $q->Tr(
      $q->td('Share Password:'),
      $q->td($feedpwd)
   );
   if ($spottype eq 1) {
      print $q->Tr(
         $q->td('APRS Call:'),
         $q->td($aprscall)
      );
      print $q->Tr(
         $q->td('APRS Type:'),
         $q->td($aprstype)
      );
      print $q->Tr(
         $q->td('Symbol (Tracking):'),
         $q->td($aprssymtk)
      );
      print $q->Tr(
         $q->td('Symbol (OK):'),
         $q->td($aprssymok)
      );
   }
   if (($spottype eq 2) || ($spottype eq 0)) {
      print $q->Tr(
         $q->td('SPOT Name:'),
         $q->td($spotname)
      );
   }


   print $q->end_table;

   print $q->start_form(-name => 'main', -method => 'POST');
   print $q->hidden(-name => 'spottype', -value => $spottype);
   print $q->hidden(-name => 'action', -value => 'edit');
   print $q->submit(-value => 'Edit');
   print $q->end_form;

   print "<br><a href=\"spotmenu.pl\">Cancel</a>";

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub edit_spotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable

   # Perform a DB query to find all data relating to the given ESN
   my @trecords;
   $tquery="SELECT spottype FROM spotusers WHERE esn='$esn'";
   $tquery_handle = $dbconnect->prepare($tquery);
   $tquery_handle->execute();
   while (@trecords = $tquery_handle->fetchrow_array()) {
      ($spottype) = @trecords;
   }

   if ($spottype eq "U") { $uquery="SELECT sharecode,feedpwd FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 0) { $uquery="SELECT sharecode,feedpwd,spotname FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 1) { $uquery="SELECT sharecode,feedpwd,aprscall,aprstype,aprssymtk,aprssymok FROM spotusers WHERE esn='$esn'"; }
   if ($spottype eq 2) { $uquery="SELECT sharecode,feedpwd,spotname FROM spotusers WHERE esn='$esn'"; }

   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();
   while (@urecords = $uquery_handle->fetchrow_array()) {
      if ($spottype eq "U") { ($sharecode,$feedpwd) = @urecords; }
      if ($spottype eq 0) { ($sharecode,$feedpwd,$spotname) = @urecords; }
      if ($spottype eq 1) { ($sharecode,$feedpwd,$aprscall,$aprstype,$aprssymtk,$aprssymok) = @urecords; }
      if ($spottype eq 2) { ($sharecode,$feedpwd,$spotname) = @urecords; }
   }

   $outputmode="Unverified Share URL" if ($spottype eq "U");
   $outputmode="None" if ($spottype eq 0);
   $outputmode="APRS" if ($spottype eq 1);
   $outputmode="Aviation" if ($spottype eq 2);

   # Start the HTML output
   print $q->header();
   print $q->start_html(
      -title => 'SPOT User Data',
      -style => {'src' => '../style.css'},
   );

   print $q->h2("Edit Details for SPOT ESN $esn");

   print $q->start_form(-name => 'main', -method => 'POST');

   print $q->p("Output Mode: $outputmode");

   print $q->start_table;
   print $q->Tr(
      $q->td('Share Code:'),
      $q->td($q->textfield(-name => "sharecode", -size => 50, value => $sharecode))   
   );
   print $q->Tr(
      $q->td('Share Password:'),
      $q->td($q->textfield(-name => "feedpwd", -size => 20, value => $feedpwd))
   );
   if ($spottype eq 1) {
      print $q->Tr(
         $q->td('APRS Call:'),
         $q->td($q->textfield(-name => "aprscall", -size => 9, value => $aprscall, -maxlength => 9))
      );
      print $q->Tr(
         $q->td('APRS Type:'),
         $q->td($q->radio_group(-name => "aprstype", -values => ['POS', 'OBJ'], default => $aprstype, -columns => 2, -rows => 1))
      );
      print $q->Tr(
         $q->td('Symbol (Tracking):'),
         $q->td($q->textfield(-name => "aprssymtk", -size => 2, value => $aprssymtk, -maxlength => 2))
      );
      print $q->Tr(
         $q->td('Symbol (OK):'),
         $q->td($q->textfield(-name => "aprssymok", -size => 2, value => $aprssymok, -maxlength => 2))
      );
   }
   if (($spottype eq 2) || ($spottype eq 0)) {
      print $q->Tr(
         $q->td('SPOT Name:'),
         $q->td($q->textfield(-name => "spotname", -size => 14, value => $spotname))
      );
   }


   print $q->end_table;

   print $q->hidden(-name => 'spottype', -value => $spottype);
   print $q->hidden(-name => 'action', -value => 'update');
   print $q->submit(-value => 'Update');
   print $q->end_form;

   print "<br><a href=\"spotdata.pl\">Cancel</a>";

   # Print the webpage footer
   &output_end($q);
}

############################################################################################

sub update_spotdata {
   my ($q) = @_;

   $q->delete('action');  # Clear out the 'action' variable
   my $spottype = $q->param('spottype');
   my $sharecode = $q->param('sharecode');
   my $feedpwd = $q->param('feedpwd');
   my $aprscall = $q->param('aprscall');
   my $aprstype = $q->param('aprstype');
   my $aprssymtk = $q->param('aprssymtk');
   my $aprssymok = $q->param('aprssymok');
   my $spotname = $q->param('spotname');


   if ($spottype eq "U") {
      $uquery="UPDATE spotusers SET sharecode='$sharecode', feedpwd='$feedpwd'
                              WHERE esn='$esn'";
   }
   if ($spottype eq 1) {
      $uquery="UPDATE spotusers SET sharecode='$sharecode', feedpwd='$feedpwd', 
                                    aprscall='$aprscall', aprstype='$aprstype',
                                    aprssymok='$aprssymok',aprssymtk='$aprssymtk'
                              WHERE esn='$esn'";
   }
   if ($spottype eq 2) {
      $uquery="UPDATE spotusers SET sharecode='$sharecode', feedpwd='$feedpwd',
                                    spotname='$spotname'
                              WHERE esn='$esn'";
   }

   $uquery_handle = $dbconnect->prepare($uquery);
   $uquery_handle->execute();

   print $q->header();
   print "<html><head><meta http-equiv=\"refresh\" content=\"0;url=spotdata.pl\"></head></html>";
}

############################################################################################

# Outputs the HTML footer and end tags
sub output_end {
   my ($q) = @_;
   print $q->div("Something useful here...");
   print $q->end_html;
}

