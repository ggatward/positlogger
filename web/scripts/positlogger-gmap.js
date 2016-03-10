    var map;
    var markers = [];
    var infoWindow;
    var locationSelect;
    var markerNodes;

    function load() {
      // Set initial state of the alert box
      hideNoPosit();
      hideDateErr();
      hideSameDateErr();

      map = new google.maps.Map(document.getElementById("map_canvas"), {
        center: new google.maps.LatLng(-27.7223, 133.8816),
        zoom: 5,
        mapTypeId: 'roadmap',
        mapTypeControlOptions: {
          style: google.maps.MapTypeControlStyle.DROPDOWN_MENU,
          mapTypes: [google.maps.MapTypeId.ROADMAP, google.maps.MapTypeId.HYBRID, google.maps.MapTypeId.SATELLITE, google.maps.MapTypeId.TERRAIN] 
        }
      });
      infoWindow = new google.maps.InfoWindow();

      locationSelect = document.getElementById("locationSelect");
      locationSelect.onchange = function() {
        var markerNum = locationSelect.options[locationSelect.selectedIndex].value;
        if (markerNum != "none"){
          google.maps.event.trigger(markers[markerNum], 'click');
        }
      };
   }

   function clearLocations() {
     infoWindow.close();
     for (var i = 0; i < markers.length; i++) {
       markers[i].setMap(null);
     }
     markers.length = 0;

     locationSelect.innerHTML = "";
     var option = document.createElement("option");
     option.value = "none";
     option.innerHTML = "See all results:";
     locationSelect.appendChild(option);
   }

   function getLocations() {
     var startdate = document.getElementById("startDate").value;
     var enddate = document.getElementById("endDate").value;
   
     getCookie();    // Check session expiry
     showBusy();     // Display the 'busy' animation while we get data
     hideNoPosit();  // Hide the alertbox div
     hideDateErr();
     hideSameDateErr();
     clearLocations();

     // Check the entered date range is valid (end not before start)
     if (startdate > enddate) {
       hideBusy();     // Turn off the 'Busy' animation
       showDateErr();  // Show the alertbox div
     } else {
       hideDateErr();
       hideSameDateErr();
     }

     var searchUrl = 'genxml.php?start=' + startdate + '&end=' + enddate;
     downloadUrl(searchUrl, function(data) {
       var xml = parseXml(data);
       markerNodes = xml.documentElement.getElementsByTagName("marker");
       hideBusy();       // Turn off the 'Busy' animation
       if (markerNodes.length < 1) {
         showNoPosit();  // Show the alertbox div
       } else {
         hideNoPosit();  // Hide the alertbox div
         showKml();      // Show the KML icon since we have valid posits
         var bounds = new google.maps.LatLngBounds();
         for (var i = 0; i < markerNodes.length; i++) {
           var timestamp = markerNodes[i].getAttribute("timestamp");
           var category = markerNodes[i].getAttribute("category");
           var msgtype = markerNodes[i].getAttribute("msgtype");
           var message = markerNodes[i].getAttribute("message");
           // Posit truncated to 4 decimals for DISPLAY purpose
           var latmod = parseFloat(markerNodes[i].getAttribute("lat")).toFixed(4);
           var lngmod = parseFloat(markerNodes[i].getAttribute("lng")).toFixed(4);
           var latlngmod = latmod + ",  " + lngmod;
           // REAL Posit as plotted on map
           var latlng = new google.maps.LatLng(
               parseFloat(markerNodes[i].getAttribute("lat")),
               parseFloat(markerNodes[i].getAttribute("lng")));

           createOption(category, timestamp, i);
           createMarker(latlng, category, timestamp, msgtype, message, latlngmod);
           bounds.extend(latlng);
           // By default show all markers
           show(category);
         }
         map.fitBounds(bounds);
         locationSelect.style.visibility = "visible";
         locationSelect.onchange = function() {
           var markerNum = locationSelect.options[locationSelect.selectedIndex].value;
           google.maps.event.trigger(markers[markerNum], 'click');
         };
       };
     });
   }


    function createMarker(latlng, category, timestamp, msgtype, message, latlngmod) {
      var customIcons = {
        spotTRACK: {
          icon: 'mapIcons/spot-track.png',
          shadow: 'mapIcons/spot-track_shadow.png'
        },
        spotOK: {
          icon: 'mapIcons/spot.png',
          shadow: 'mapIcons/spot_shadow.png'
        },
        spotCUSTOM: {
          icon: 'mapIcons/marker_green.png',
          shadow: 'mapIcons/spot_shadow.png'
        },
        spotHELP: {
          icon: 'mapIcons/marker_blue.png',
          shadow: 'mapIcons/spot_shadow.png'
        },
        spotEMERGENCY: {
          icon: 'mapIcons/marker_red.png',
          shadow: 'mapIcons/spot_shadow.png'
        },
        hfrc: {
          icon: 'mapIcons/hfrc.png',
          shadow: 'http://labs.google.com/ridefinder/images/mm_20_shadow.png'
        }
      };

      var icontype = category + msgtype;
      var html = "<b>" + category.toUpperCase() + " " + msgtype + "</b><br>" + latlngmod + "<br>" + timestamp + "<br>" + message;
      var icon = customIcons[icontype] || {};
      var marker = new google.maps.Marker({
        map: map,
	category: category,
	msgtype: msgtype,
        position: latlng,
        icon: icon.icon,
        shadow: icon.shadow
      });

      google.maps.event.addListener(marker, 'click', function() {
        map.panTo(marker.getPosition());
        infoWindow.setContent(html);
        infoWindow.open(map, marker);
      });
      markers.push(marker);
    }

    function createOption(category, timestamp, num) {
      var option = document.createElement("option");
      option.value = num;
      option.innerHTML = category + "(" + timestamp + ")";
      locationSelect.appendChild(option);
    }

    // Work in progress - we want to recreate the dropdown list based on what is visible....
    function updateOption(category) {
      var option = document.createElement("option");
      for (var i=0; i<markers.length; i++) {
        option.value = num;
        if (markers[i].setVisible == true) {
          option.innerHTML = i + category + "(" + timestamp + ")";
          locationSelect.appendChild(option);
        }
      }
    }

    function downloadUrl(url, callback) {
      var request = window.ActiveXObject ?
          new ActiveXObject('Microsoft.XMLHTTP') :
          new XMLHttpRequest;

      request.onreadystatechange = function() {
        if (request.readyState == 4) {
          request.onreadystatechange = doNothing;
          callback(request.responseText, request.status);
        }
      };

      request.open('GET', url, true);
      request.send(null);
    }

    function parseXml(str) {
      if (window.ActiveXObject) {
        var doc = new ActiveXObject('Microsoft.XMLDOM');
        doc.loadXML(str);
        return doc;
      } else if (window.DOMParser) {
        return (new DOMParser).parseFromString(str, 'text/xml');
      }
    }

    function doNothing() {}

    // Shows all markers of a particular category, and ensures the checkbox is checked
    function show(category) {
      for (var i=0; i<markers.length; i++) {
        if (markers[i].category == category) {
          markers[i].setVisible(true);
        }
      }
      // Check the checkbox
      document.getElementById(category+"box").checked = true;
    }

    // Hides all markers of a particular category, and ensures the checkbox is cleared
    function hide(category) {
      for (var i=0; i<markers.length; i++) {
        if (markers[i].category == category) {
          markers[i].setVisible(false);
        } 
      }
      // Clear the checkbox
      document.getElementById(category+"box").checked = false;
      // Close the info window, in case its open on a marker that we just hid
      //infowindow.close();
    }

    function boxclick(box,category) {
      if (box.checked) {
        show(category);
      } else {
        hide(category);
      }
      // Rebuild the posit list
      updateOption(category);
    }

