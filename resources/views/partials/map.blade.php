<style>
    #map {
        height: 400px;
        width: 100%;
        margin-top: 15px;
    }

    .autocomplete-results {
        position: absolute;
        background: #fff;
        border: 1px solid #ccc;
        width: 100%;
        z-index: 1055;
        max-height: 250px;
        overflow-y: auto;
    }

    .autocomplete-item {
        padding: 8px 12px;
        cursor: pointer;
    }

    .autocomplete-item:hover {
        background: #f1f1f1;
    }
</style>
<div class="mb-3 position-relative">
    <label class="form-label">Address</label>

    <input type="text" id="address" name="address" value="{{ old('address', $address ?? '') }}" class="form-control"
        placeholder="Search locations" autocomplete="off" required>

    <div id="results" class="autocomplete-results d-none"></div>
</div>

<input type="hidden" id="latitude" name="latitude" value="{{ old('latitude', $lat ?? 22.4707) }}">
<input type="hidden" id="longitude" name="longitude" value="{{ old('longitude', $lng ?? 70.0577) }}">

<div id="map" class="border"></div>
{{-- AIzaSyBHd5Y2NL8JoHhzNrsbeK2cS2LJXKYxj00 --}}

@push('scripts')
    <script src="https://maps.googleapis.com/maps/api/js?key=demo&callback=initMap" async defer></script>

    <script>
        const API_KEY = "demo";

        let map, marker, geocoder;
        let isSelectingFromAutocomplete = false;

        const addressInput = document.getElementById("address");
        const resultsBox = document.getElementById("results");

        let sessionToken = crypto.randomUUID();

        function initMap() {

            const latInput = document.getElementById("latitude");
            const lngInput = document.getElementById("longitude");

            let lat = parseFloat(latInput.value);
            let lng = parseFloat(lngInput.value);

            // fallback only if invalid
            if (isNaN(lat) || isNaN(lng)) {
                lat = 22.3039;
                lng = 70.8022;
            }

            const location = {
                lat,
                lng
            };

            geocoder = new google.maps.Geocoder();

            map = new google.maps.Map(document.getElementById("map"), {
                center: location,
                zoom: 15
            });

            marker = new google.maps.Marker({
                map,
                position: location,
                draggable: true
            });

            // for address matches saved coords
            reverseGeocode(lat, lng);

            marker.addListener("dragend", e => {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();

                setLocationData(lat, lng);
                reverseGeocode(lat, lng);
            });

            map.addListener("click", e => {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();

                marker.setPosition(e.latLng);
                setLocationData(lat, lng);
                reverseGeocode(lat, lng);
            });
        }


        function setLocationData(lat, lng) {
            document.getElementById("latitude").value = lat;
            document.getElementById("longitude").value = lng;
        }

        function reverseGeocode(lat, lng) {
            geocoder.geocode({
                location: {
                    lat,
                    lng
                }
            }, (results, status) => {
                if (status === "OK" && results[0]) {
                    addressInput.value = results[0].formatted_address;
                }
            });
        }

        function geocodeAddress(address) {
            if (!address) return;

            geocoder.geocode({
                address
            }, (results, status) => {
                if (status === "OK" && results[0]) {
                    const loc = results[0].geometry.location;
                    const lat = loc.lat();
                    const lng = loc.lng();

                    map.setCenter({
                        lat,
                        lng
                    });
                    map.setZoom(15);
                    marker.setPosition({
                        lat,
                        lng
                    });

                    setLocationData(lat, lng);
                    addressInput.value = results[0].formatted_address;
                }
            });
        }

        // Autocomplete input
        addressInput.addEventListener("input", async () => {
            isSelectingFromAutocomplete = false;

            const query = addressInput.value.trim();

            if (query.length < 3) {
                resultsBox.classList.add("d-none");
                return;
            }

            const response = await fetch(
                "https://places.googleapis.com/v1/places:autocomplete", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-Goog-Api-Key": API_KEY,
                        "X-Goog-FieldMask": "suggestions.placePrediction.placeId,suggestions.placePrediction.text"
                    },
                    body: JSON.stringify({
                        input: query,
                        sessionToken,
                        includedRegionCodes: ["IN"]
                    })
                }
            );

            const data = await response.json();
            renderResults(data.suggestions || []);
        });

        function renderResults(suggestions) {
            resultsBox.innerHTML = "";

            if (!suggestions.length) {
                resultsBox.classList.add("d-none");
                return;
            }

            resultsBox.classList.remove("d-none");

            suggestions.forEach(item => {
                const div = document.createElement("div");
                div.className = "autocomplete-item";
                div.textContent = item.placePrediction.text.text;

                div.addEventListener("mousedown", () => {
                    isSelectingFromAutocomplete = true;
                    selectPlace(
                        item.placePrediction.placeId,
                        div.textContent
                    );
                });

                resultsBox.appendChild(div);
            });
        }

        async function selectPlace(placeId, text) {
            resultsBox.classList.add("d-none");
            addressInput.value = text;

            const response = await fetch(
                `https://places.googleapis.com/v1/places/${placeId}`, {
                    headers: {
                        "X-Goog-Api-Key": API_KEY,
                        "X-Goog-FieldMask": "location,formattedAddress"
                    }
                }
            );

            const place = await response.json();

            const lat = place.location.latitude;
            const lng = place.location.longitude;

            map.setCenter({
                lat,
                lng
            });
            map.setZoom(15);
            marker.setPosition({
                lat,
                lng
            });

            setLocationData(lat, lng);
            addressInput.value = place.formattedAddress;

            sessionToken = crypto.randomUUID();
        }

        //manual address edit handling
        addressInput.addEventListener("blur", () => {
            if (!isSelectingFromAutocomplete) {
                geocodeAddress(addressInput.value.trim());
            }
            resultsBox.classList.add("d-none");
        });

        addressInput.addEventListener("keydown", e => {
            if (e.key === "Enter") {
                e.preventDefault();
                resultsBox.classList.add("d-none");
                geocodeAddress(addressInput.value.trim());
            }
        });

        document.addEventListener("click", e => {
            if (!e.target.closest(".autocomplete-results") && e.target !== addressInput) {
                resultsBox.classList.add("d-none");
            }
        });
    </script>
@endpush
