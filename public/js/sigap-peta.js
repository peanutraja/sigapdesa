/*
 * Pilihan tampilan dasar peta (Jalan / Satelit) untuk peta penanda titik rumah
 * di form Input & Edit Data Penduduk.
 *   SigapPeta.pasangLayerDasar(map);
 */
(function (global) {
    'use strict';

    var ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/';

    function pasangLayerDasar(map) {
        var jalan = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap'
        });

        // Foto satelit + nama jalan & tempat di atasnya agar tetap mudah mengenali lokasi
        var satelit = L.layerGroup([
            L.tileLayer(ESRI + 'World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19, maxNativeZoom: 19, attribution: 'Citra © Esri, Maxar, Earthstar Geographics'
            }),
            L.tileLayer(ESRI + 'Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, opacity: 0.9 }),
            L.tileLayer(ESRI + 'Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19 })
        ]);

        jalan.addTo(map);
        L.control.layers({ '🗺️ Jalan': jalan, '🛰️ Satelit': satelit }, null, { position: 'topright', collapsed: false }).addTo(map);
        return { jalan: jalan, satelit: satelit };
    }

    global.SigapPeta = { pasangLayerDasar: pasangLayerDasar };
})(window);
