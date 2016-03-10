
$(function() {
  ///////////////////////////////////////////////////////////////////////
  // Date search start-date
  $("#startDate").datepicker({
    dateFormat: 'yy-mm-dd',
    showOn: "button",
    buttonImage: "images/calendar.gif",
    changeMonth: true,
    changeYear: true,
    showButtonPanel: true
  });
  // Date search end-date
  $("#endDate").datepicker({
    dateFormat: 'yy-mm-dd',
    showOn: "button",
    buttonImage: "images/calendar.gif",
    changeMonth: true,
    changeYear: true,
    showButtonPanel: true
  });

  ///////////////////////////////////////////////////////////////////////
  // Click the date search button 1 second after loading the page - relies on default dates being populated
  setTimeout(function(){
    $("#dsearch").click();
  },1000);

  ///////////////////////////////////////////////////////////////////////
  // Tooltip popup (Triggers on <... title="xxx"> and  <img ... alt="xxx">
  $(function() {
    $( document ).tooltip({
      items: "img, [title]",
      content: function() {
        var element = $( this );
        if ( element.is( "[title]" ) ) {
          return element.attr( "title" );
        }
        if ( element.is( "img" ) ) {
          return element.attr( "alt" );
        }
      }
    });
  });

  ///////////////////////////////////////////////////////////////////////
  // Print Page (pass in required div)
  function PrintElem(elem) {
    Popup($(elem).html());
  }

  function Popup(data) {
    var mywindow = window.open('', 'my div', 'height=400,width=600');
    mywindow.document.write('<html><head><title>my div</title>');
    mywindow.document.write('</head><body >');
    mywindow.document.write(data);
    mywindow.document.write('</body></html>');

    mywindow.print();
    mywindow.close();

    return true;
  }

});


///////////////////////////////////////////////////////////////////////
// Functions dealing with the alertbox on the main.php
//
function showNoPosit() {   
  $('#alertbox').show();
  $('#kmllink').hide();
}
function hideNoPosit() {
  $('#alertbox').hide();
}
function showDateErr() {
  $('#alertbox1').show();
  $('#kmllink').hide();
}
function hideDateErr() {
  $('#alertbox1').hide();
}
function showSameDateErr() {
  $('#alertbox2').show();
  $('#kmllink').hide();
}
function hideSameDateErr() {
  $('#alertbox2').hide();
}
function showKml(){
  $('#kmllink').show();
}

 
///////////////////////////////////////////////////////////////////////
// AJAX Page Loading image functionality
//
$(document).ready(function() {
  // Setup the ajax indicator
  $('body').append('<div id="ajaxBusy"><p><img src="images/loading.gif"></p></div>');
      
  $('#ajaxBusy').css({
    display:"none",
    margin:"0px",
    paddingLeft:"0px",
    paddingRight:"0px",
    paddingTop:"0px",
    paddingBottom:"0px",
    position:"absolute",
    left:"55%",
    top:"50%",
    width:"auto"
  });
});
  
// This function SHOULD work for all AJAX calls, but for some reason doesn't play on the GMap
$(document).ajaxStart(function(){
   $('#ajaxBusy').show();
 }).ajaxStop(function(){
   $('#ajaxBusy').hide();
 });

// Additional functions for GMap workaround
function showBusy(){
  $('#ajaxBusy').show();
}
function hideBusy(){
  $('#ajaxBusy').hide();
}


///////////////////////////////////////////////////////////////////////
// Functions to show and hide various divs
function showEditDevice() {
  getCookie();
  setCookie();
  $('#alertbox').hide();
  $('#EditDevice').show();
  $('#NewDevList').hide();
  $('#AddSpotDevice').hide();
  $('#AddHfrcDevice').hide();
}
function showNewDevList() {
  getCookie();
  setCookie();
  $('#alertbox').hide();
  $('#EditDevice').hide();
  $('#NewDevList').show();
  $('#AddSpotDevice').hide();
  $('#AddHfrcDevice').hide();
}
function hideNewDevList() {
  getCookie();
  setCookie();
  $('#EditDevice').hide();
  $('#NewDevList').hide();
  $('#AddSpotDevice').hide();
  $('#AddHfrcDevice').hide();
}
function showAddSpotDevice() {
  getCookie();
  setCookie();
  $('#EditDevice').hide();
  $('#NewDevList').hide();
  $('#AddSpotDevice').show();
  $('#AddHfrcDevice').hide();
}
function showAddHfrcDevice() {
  getCookie();
  setCookie();
  $('#EditDevice').hide();
  $('#NewDevList').hide();
  $('#AddSpotDevice').hide();
  $('#AddHfrcDevice').show();
}

