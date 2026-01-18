/**
 * map.js
 * ----------
 * Leaflet map initialization.
 * IMPORTANT: Leaflet CSS/JS must be loaded in index.php before this file.
 * - Uses campus coordinates (lat/lng)
 * - Adds a marker + popup
 */

// Put your final coordinates here (Kolokotroni 110, Pireas)
const campusLat = 37.941223;
const campusLng = 23.644209;

// Create the map and set initial view (zoom 16 is good for a building-level marker)
const map = L.map('map').setView([campusLat, campusLng], 13);

// Map tiles (OpenStreetMap)
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap'
}).addTo(map);

// Marker + popup
L.marker([campusLat, campusLng])
  .addTo(map)
  .bindPopup("Μitropolitiko Campus Peiraia")
  .openPopup();