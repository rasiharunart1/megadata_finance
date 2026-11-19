/**
 * Pemilih lokasi perusahaan di peta (Leaflet + OpenStreetMap/Nominatim).
 *
 * Markup: elemen [data-location-picker] berisi
 *   [data-lp-map]            wadah peta
 *   [data-lp-search]         kotak cari alamat, [data-lp-search-btn] tombol cari, [data-lp-results] daftar hasil
 *   [data-lp-lat], [data-lp-lng]   input koordinat
 *   [data-lp-field="address|city|province|postal_code"]   input alamat
 *   [data-lp-fill]           tombol "isi alamat dari titik peta"
 *   [data-lp-clear]          tombol hapus lokasi
 *
 * Klik peta atau seret pin untuk menentukan titik. Alamat yang masih kosong terisi otomatis
 * dari titik tersebut (reverse geocoding); tombol "isi alamat" menimpa semua kolom alamat.
 */
(function () {
    'use strict';

    var NOMINATIM = 'https://nominatim.openstreetmap.org';
    var DEFAULT_VIEW = { lat: -2.5, lng: 118, zoom: 5 };

    function round(n) {
        return Math.round(n * 1e7) / 1e7;
    }

    function validPoint(lat, lng) {
        return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
    }

    function parseAddress(data) {
        var a = (data && data.address) || {};
        var street = [a.road || a.pedestrian || a.path, a.house_number].filter(Boolean).join(' ');
        var area = a.village || a.suburb || a.neighbourhood || a.quarter || a.hamlet;
        var district = a.city_district || '';
        var parts = [street, area, district].filter(Boolean);

        return {
            address: parts.length ? parts.join(', ') : (data && data.display_name) || '',
            city: a.city || a.town || a.regency || a.county || a.municipality || '',
            province: a.state || a.region || '',
            postal_code: a.postcode || '',
        };
    }

    function init(root) {
        if (root.__locationPicker || typeof L === 'undefined') {
            return;
        }
        root.__locationPicker = true;

        var mapEl = root.querySelector('[data-lp-map]');
        var latEl = root.querySelector('[data-lp-lat]');
        var lngEl = root.querySelector('[data-lp-lng]');
        var searchEl = root.querySelector('[data-lp-search]');
        var searchBtn = root.querySelector('[data-lp-search-btn]');
        var resultsEl = root.querySelector('[data-lp-results]');
        var statusEl = root.querySelector('[data-lp-status]');
        var fillBtn = root.querySelector('[data-lp-fill]');
        var clearBtn = root.querySelector('[data-lp-clear]');
        var fields = {};
        root.querySelectorAll('[data-lp-field]').forEach(function (el) {
            fields[el.getAttribute('data-lp-field')] = el;
        });

        var map = L.map(mapEl, { scrollWheelZoom: false }).setView([DEFAULT_VIEW.lat, DEFAULT_VIEW.lng], DEFAULT_VIEW.zoom);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        // Zoom dengan scroll hanya setelah peta diklik, agar scroll halaman tidak terganggu
        map.on('focus', function () { map.scrollWheelZoom.enable(); });
        map.on('blur', function () { map.scrollWheelZoom.disable(); });

        var marker = null;

        function setStatus(text) {
            if (statusEl) {
                statusEl.textContent = text || '';
            }
        }

        function fillFields(parsed, force) {
            Object.keys(parsed).forEach(function (key) {
                var el = fields[key];
                if (el && parsed[key] && (force || !el.value.trim())) {
                    el.value = parsed[key];
                }
            });
        }

        function reverse(lat, lng, force) {
            setStatus('Mengambil alamat dari titik peta...');
            fetch(NOMINATIM + '/reverse?format=jsonv2&addressdetails=1&accept-language=id&lat=' + lat + '&lon=' + lng)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    fillFields(parseAddress(data), force);
                    setStatus('Alamat diisi dari titik peta. Periksa dan ubah bila perlu.');
                })
                .catch(function () {
                    setStatus('Tidak bisa mengambil alamat otomatis. Isi alamat secara manual.');
                });
        }

        function setPoint(lat, lng, opts) {
            opts = opts || {};
            lat = round(lat);
            lng = round(lng);
            latEl.value = lat;
            lngEl.value = lng;

            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    var p = marker.getLatLng();
                    setPoint(p.lat, p.lng, { reverse: true });
                });
            } else {
                marker.setLatLng([lat, lng]);
            }

            if (opts.zoom) {
                map.setView([lat, lng], opts.zoom);
            }
            if (opts.reverse) {
                reverse(lat, lng, false);
            }
        }

        map.on('click', function (e) {
            setPoint(e.latlng.lat, e.latlng.lng, { reverse: true });
        });

        function onCoordChange() {
            var lat = parseFloat(String(latEl.value).replace(',', '.'));
            var lng = parseFloat(String(lngEl.value).replace(',', '.'));
            if (validPoint(lat, lng)) {
                setPoint(lat, lng, { zoom: 15 });
            }
        }
        latEl.addEventListener('change', onCoordChange);
        lngEl.addEventListener('change', onCoordChange);

        function renderResults(items) {
            resultsEl.innerHTML = '';
            if (!items.length) {
                var empty = document.createElement('div');
                empty.className = 'px-3 py-2 text-xs text-slate-500';
                empty.textContent = 'Lokasi tidak ditemukan. Coba kata kunci lain atau klik langsung di peta.';
                resultsEl.appendChild(empty);
                resultsEl.hidden = false;
                return;
            }
            items.forEach(function (item) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'block w-full text-left px-3 py-2 text-[13px] hover:bg-[var(--row-hover)] border-b last:border-b-0 border-[var(--divider)]';
                btn.textContent = item.display_name;
                btn.addEventListener('click', function () {
                    setPoint(parseFloat(item.lat), parseFloat(item.lon), { zoom: 16 });
                    fillFields(parseAddress(item), false);
                    resultsEl.hidden = true;
                    setStatus('Titik dipilih. Geser pin untuk menyesuaikan posisi.');
                });
                resultsEl.appendChild(btn);
            });
            resultsEl.hidden = false;
        }

        function search() {
            var q = searchEl.value.trim();
            if (q.length < 3) {
                setStatus('Ketik minimal 3 huruf untuk mencari lokasi.');
                return;
            }
            setStatus('Mencari lokasi...');
            fetch(NOMINATIM + '/search?format=jsonv2&addressdetails=1&limit=6&countrycodes=id&accept-language=id&q=' + encodeURIComponent(q))
                .then(function (r) { return r.json(); })
                .then(function (items) {
                    setStatus('');
                    renderResults(items);
                })
                .catch(function () {
                    setStatus('Pencarian gagal. Periksa koneksi internet atau klik langsung di peta.');
                });
        }

        searchBtn.addEventListener('click', search);
        searchEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                search();
            }
        });

        if (fillBtn) {
            fillBtn.addEventListener('click', function () {
                var lat = parseFloat(latEl.value);
                var lng = parseFloat(lngEl.value);
                if (validPoint(lat, lng)) {
                    reverse(lat, lng, true);
                } else {
                    setStatus('Tentukan titik di peta terlebih dahulu.');
                }
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (marker) {
                    map.removeLayer(marker);
                    marker = null;
                }
                latEl.value = '';
                lngEl.value = '';
                setStatus('Lokasi peta dihapus.');
            });
        }

        var startLat = parseFloat(latEl.value);
        var startLng = parseFloat(lngEl.value);
        if (validPoint(startLat, startLng)) {
            setPoint(startLat, startLng, { zoom: 15 });
        }

        // Peta di dalam modal/tab tersembunyi perlu dihitung ulang ukurannya
        setTimeout(function () { map.invalidateSize(); }, 250);
    }

    function boot() {
        document.querySelectorAll('[data-location-picker]').forEach(init);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
