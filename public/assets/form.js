/**
 * Behaviour of the download form:
 *  - place search with the Open-Meteo geocoding service (no API key; fills name, coordinates, UTC offset)
 *  - "My location" button (browser geolocation)
 *  - submit: posts the form with fetch and saves the returned PDF; errors are shown on the page
 *    (without JavaScript the form still works as a normal POST).
 */
(function () {
    'use strict';

    var GEOCODING_URL = 'https://geocoding-api.open-meteo.com/v1/search';

    var form = document.getElementById('calendar-form');
    var queryInput = document.getElementById('place-query');
    var searchButton = document.getElementById('search-button');
    var locateButton = document.getElementById('locate-button');
    var resultsList = document.getElementById('search-results');
    var searchMessage = document.getElementById('search-message');
    var placeInput = document.getElementById('place');
    var latitudeInput = document.getElementById('latitude');
    var longitudeInput = document.getElementById('longitude');
    var timezoneInput = document.getElementById('timezone');
    var languageSelect = document.getElementById('lang');
    var yearInput = document.getElementById('year');
    var submitButton = document.getElementById('submit-button');
    var statusLine = document.getElementById('status');

    /** Offset from UTC in hours (rounded to a quarter hour) of an IANA time zone on 1 January of a year. */
    function utcOffsetHours(timeZone, year) {
        try {
            var instant = new Date(Date.UTC(year, 0, 1, 12, 0, 0));
            var parts = {};
            new Intl.DateTimeFormat('en-US', {
                timeZone: timeZone, hourCycle: 'h23', year: 'numeric', month: 'numeric',
                day: 'numeric', hour: 'numeric', minute: 'numeric', second: 'numeric'
            }).formatToParts(instant).forEach(function (part) { parts[part.type] = parseInt(part.value, 10); });
            var localAsUtc = Date.UTC(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second);
            return Math.round((localAsUtc - instant.getTime()) / 900000) / 4;
        } catch (error) {
            return null;
        }
    }

    /** Fills the place fields; any argument may be null to leave that field unchanged. */
    function applyLocation(name, latitude, longitude, timeZone) {
        if (name !== null) { placeInput.value = name; }
        latitudeInput.value = (Math.round(latitude * 100) / 100).toString();
        longitudeInput.value = (Math.round(longitude * 100) / 100).toString();
        if (timeZone) {
            var offset = utcOffsetHours(timeZone, parseInt(yearInput.value, 10) || new Date().getFullYear());
            if (offset !== null) { timezoneInput.value = offset.toString(); }
            searchMessage.textContent = 'Time zone: ' + timeZone + ' (UTC' + (offset >= 0 ? '+' : '') + offset + ').';
        }
    }

    function clearResults() {
        resultsList.innerHTML = '';
        resultsList.hidden = true;
    }

    function showResults(places) {
        clearResults();
        places.forEach(function (place) {
            var item = document.createElement('li');
            var button = document.createElement('button');
            button.type = 'button';
            var region = [place.admin1, place.country].filter(Boolean).join(', ');
            button.textContent = place.name;
            var detail = document.createElement('small');
            detail.textContent = region + ' \u00b7 ' + place.latitude.toFixed(2) + ', ' + place.longitude.toFixed(2);
            button.appendChild(detail);
            button.addEventListener('click', function () {
                applyLocation([place.name, place.admin1, place.country].filter(Boolean).join(', '),
                    place.latitude, place.longitude, place.timezone);
                clearResults();
            });
            item.appendChild(button);
            resultsList.appendChild(item);
        });
        resultsList.hidden = places.length === 0;
    }

    /** Searches places; names are returned in the language chosen for the calendar when available. */
    function searchPlaces() {
        var query = queryInput.value.trim();
        if (query.length < 2) {
            searchMessage.textContent = 'Type at least two letters.';
            return;
        }
        searchMessage.textContent = 'Searching\u2026';
        clearResults();
        var url = GEOCODING_URL + '?name=' + encodeURIComponent(query) + '&count=8&format=json&language='
            + encodeURIComponent(languageSelect.value.split('-')[0]);
        fetch(url)
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            })
            .then(function (data) {
                var places = data.results || [];
                searchMessage.textContent = places.length ? 'Choose a place:' : 'No place found. Enter the coordinates by hand.';
                showResults(places);
            })
            .catch(function () {
                searchMessage.textContent = 'The place search is not available right now. Enter the coordinates by hand.';
            });
    }

    searchButton.addEventListener('click', searchPlaces);
    queryInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); searchPlaces(); }
    });

    locateButton.addEventListener('click', function () {
        if (!navigator.geolocation) {
            searchMessage.textContent = 'This browser cannot tell your location.';
            return;
        }
        searchMessage.textContent = 'Asking the browser for your location\u2026';
        navigator.geolocation.getCurrentPosition(function (position) {
            var zone = (Intl.DateTimeFormat().resolvedOptions() || {}).timeZone;
            applyLocation(null, position.coords.latitude, position.coords.longitude, zone);
            if (!zone) { searchMessage.textContent = 'Location filled in. Please check the UTC offset.'; }
        }, function () {
            searchMessage.textContent = 'Could not get your location. Enter it by hand.';
        }, { timeout: 10000 });
    });

    function setStatus(text, isError) {
        statusLine.textContent = text;
        statusLine.className = 'status' + (isError ? ' error' : '');
    }

    /** Saves a PDF blob using the file name from the Content-Disposition header. */
    function saveBlob(blob, disposition) {
        var match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition || '');
        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = match ? decodeURIComponent(match[1]) : 'biodynamic-calendar.pdf';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 10000);
    }

    form.addEventListener('submit', function (event) {
        if (!window.fetch || !window.URL || !form.reportValidity()) { return; }   // plain form post / browser messages
        event.preventDefault();
        submitButton.disabled = true;
        setStatus('Creating the calendar\u2026 a new place can take up to a minute.', false);

        fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                var type = response.headers.get('Content-Type') || '';
                if (response.ok && type.indexOf('application/pdf') === 0) {
                    return response.blob().then(function (blob) {
                        saveBlob(blob, response.headers.get('Content-Disposition'));
                        setStatus('Done - the PDF was downloaded.', false);
                    });
                }
                return response.json().then(function (data) {
                    throw new Error((data.errors || ['Unexpected error.']).join(' '));
                }, function () {
                    throw new Error('The server returned an unexpected response (HTTP ' + response.status + ').');
                });
            })
            .catch(function (error) { setStatus(error.message, true); })
            .then(function () { submitButton.disabled = false; });
    });
}());
