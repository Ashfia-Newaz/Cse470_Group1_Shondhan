{{--
    F6 map pin picker (Leaflet + OpenStreetMap, free, no API key).
    Click the map or "Use my location" to drop a pin. It fills the hidden latitude/longitude
    inputs and, using the free Nominatim API, the "Place name" field.
--}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="field">
    Where did you see them?
    <span class="muted">Click on the map to drop a pin. You can drag the pin to adjust it.</span>
    <div id="pickerMap" style="height: 340px; border-radius: 8px; border: 1px solid var(--input-border);"></div>
    <div>
        <button type="button" id="useMyLocation" class="btn btn-outline btn-small">Use my location</button>
    </div>
</div>

<input type="hidden" name="latitude" id="latitude" value="{{ $lat ?? old('latitude') }}">
<input type="hidden" name="longitude" id="longitude" value="{{ $lng ?? old('longitude') }}">

<script>
document.addEventListener('DOMContentLoaded', function () {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const placeInput = document.getElementById('location_text');
    const hasOld = latInput.value && lngInput.value;

    // Start at the saved pin (editing / after a validation error) or at Dhaka
    const start = hasOld ? [parseFloat(latInput.value), parseFloat(lngInput.value)] : [23.8103, 90.4125];
    const map = L.map('pickerMap').setView(start, hasOld ? 16 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;

    function setPin(latlng, lookUpName) {
        latInput.value = latlng.lat.toFixed(7);
        lngInput.value = latlng.lng.toFixed(7);

        if (!marker) {
            marker = L.marker(latlng, { draggable: true }).addTo(map);
            marker.on('dragend', e => setPin(e.target.getLatLng(), true));
        } else {
            marker.setLatLng(latlng);
        }

        if (lookUpName) {
            placeName(latlng);
        }
    }

    // Nominatim: turn the pin into a place name (optional, user can type it instead)
    function placeName(latlng) {
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&zoom=16&lat=${latlng.lat}&lon=${latlng.lng}`)
            .then(r => r.json())
            .then(d => { if (d.display_name) placeInput.value = d.display_name.substring(0, 255); })
            .catch(() => {});
    }

    if (hasOld) setPin(L.latLng(start), false);

    map.on('click', e => setPin(e.latlng, true));

    document.getElementById('useMyLocation').addEventListener('click', function () {
        if (!navigator.geolocation) {
            alert('Your browser cannot share location. Please click on the map instead.');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            pos => {
                const here = L.latLng(pos.coords.latitude, pos.coords.longitude);
                map.setView(here, 16);
                setPin(here, true);
            },
            () => alert('Could not get your location. Please click on the map instead.')
        );
    });
});
</script>
