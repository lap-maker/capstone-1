// user-hardware.js
// Handles ESP32 status polling and UI update for Hardware Status page

document.addEventListener('DOMContentLoaded', function () {
    // Only run on the hardware status page
    if (!window.location.pathname.includes('/hardware')) return;

    // Find the ESP32 component row
    const esp32Row = Array.from(document.querySelectorAll('.component-row')).find(row => {
        const name = row.querySelector('.component-name');
        return name && name.textContent.trim().toUpperCase().includes('ESP32');
    });
    if (!esp32Row) return;

    const statusPill = esp32Row.querySelector('.status-pill');
    const statusLine = esp32Row.querySelector('.component-status-line');
    const iconBox = esp32Row.querySelector('.component-icon-box');

    function setStatus(online) {
        if (online) {
            statusPill.textContent = 'Working';
            statusPill.className = 'status-pill working';
            statusLine.className = 'component-status-line working';
            iconBox.className = 'component-icon-box working';
        } else {
            statusPill.textContent = 'Not Connected';
            statusPill.className = 'status-pill neutral';
            statusLine.className = 'component-status-line neutral';
            iconBox.className = 'component-icon-box neutral';
        }
    }

    async function pollEsp32Status() {
        try {
            const resp = await fetch('/api/hardware/esp32/status');
            const data = await resp.json();
            setStatus(data.online);
        } catch (e) {
            setStatus(false);
        }
    }

    // Initial poll and then every 10 seconds
    pollEsp32Status();
    setInterval(pollEsp32Status, 10000);
});
