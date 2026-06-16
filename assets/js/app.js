/* MBSP QR Attendance — app.js */

/**
 * Render a QR code into a container element using qrcodejs.
 * @param {string} elementId  - ID of the container div
 * @param {string} text       - URL or text to encode
 * @param {number} size       - pixel size (default 200)
 */
function renderQRCode(elementId, text, size) {
    var el = document.getElementById(elementId);
    if (!el) return;
    el.innerHTML = '';
    new QRCode(el, {
        text:           text,
        width:          size || 240,
        height:         size || 240,
        colorDark:      '#003580',
        colorLight:     '#ffffff',
        correctLevel:   QRCode.CorrectLevel.M
    });
}

// Auto-render any element with data-qr-url attribute on page load
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-qr-url]').forEach(function (el) {
        var url  = el.getAttribute('data-qr-url');
        var size = parseInt(el.getAttribute('data-qr-size') || '240', 10);
        el.innerHTML = '';
        new QRCode(el, {
            text:         url,
            width:        size,
            height:       size,
            colorDark:    '#003580',
            colorLight:   '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    });

    // GPS capture for attendance forms
    var latInput   = document.getElementById('gps_latitude');
    var lngInput   = document.getElementById('gps_longitude');
    var gpsStatus  = document.getElementById('gpsStatus');

    function setGpsStatus(html) {
        if (gpsStatus) gpsStatus.innerHTML = html;
    }

    if (latInput && lngInput) {
        if (navigator.geolocation) {
            setGpsStatus('<span class="text-muted"><i class="bi bi-geo-alt me-1"></i>Mencari lokasi…</span>');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    latInput.value = pos.coords.latitude.toFixed(7);
                    lngInput.value = pos.coords.longitude.toFixed(7);
                    setGpsStatus('<span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>Lokasi berjaya dikesan</span>');
                },
                function () {
                    setGpsStatus('<span class="text-muted"><i class="bi bi-geo-alt me-1"></i>Lokasi tidak dapat dikesan (tidak wajib)</span>');
                },
                { timeout: 8000 }
            );
        } else {
            setGpsStatus('<span class="text-muted"><i class="bi bi-geo-alt me-1"></i>Pelayar tidak menyokong GPS</span>');
        }
    }

    // Print QR button
    var printBtn = document.getElementById('btnPrintQR');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }
});
