    var map;
    var markers = [];
    var infoWindow;
    var locationSelect;
    var markerNodes;

    function load() {

      map = new google.maps.Map(document.getElementById("map_canvas"), {
        center: new google.maps.LatLng(-27.7223, 133.8816),
        zoom: 5,
        mapTypeId: 'roadmap',
        disableDefaultUI: true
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

