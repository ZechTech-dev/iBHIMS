(function () {
    function updateClock() {
        const clock = document.getElementById('dashboard-time');
        if (!clock) return;

        const now = new Date();
        clock.textContent = now.toLocaleTimeString('en-PH', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        });
    }

    updateClock();
    setInterval(updateClock, 1000);
})();
