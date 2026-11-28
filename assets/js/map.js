// assets/js/map.js
// Leaflet map with a marker for the library location (public home page).

document.addEventListener("DOMContentLoaded", function () {
    const mapContainer = document.getElementById('map');

    // Initialise the map only if the map div exists on the current page
    if (mapContainer) {
        var map = L.map('map').setView([38.0772, 23.7389], 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.marker([38.0772, 23.7389]).addTo(map)
            .bindPopup('<b>Municipal Library</b><br>Central Municipal Square')
            .openPopup();
    }
});