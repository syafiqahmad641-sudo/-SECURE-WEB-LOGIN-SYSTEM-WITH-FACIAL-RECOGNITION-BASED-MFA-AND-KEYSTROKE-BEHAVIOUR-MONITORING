// Keystroke dynamics capture — loaded on dashboard, train_typing, typing_verify pages

// Always initialize globals first so any page that reads them gets defined values
window.dwell = [];
window.flight = [];
window.errors = 0;
window.timestamps = [];

document.addEventListener("DOMContentLoaded", function () {

    var path = window.location.pathname;

    // On typing_verify page: globals are initialized above so verify() can read them,
    // but we don't attach the dashboard-monitoring interval or body-focus trick.
    var isTypingVerify = path.includes("typing_verify.php");
    var isDashboard    = path.includes("dashboard.php");

    var downTime = 0;
    var lastUp = 0;

    var startTime = 0;
    var lastTypingTime = 0;
    var isSending = false;

    var historyDwell  = [];
    var historyFlight = [];

    // ============================
    // FOCUS BODY (DASHBOARD ONLY)
    // ============================

    if (isDashboard) {
        document.body.setAttribute("tabindex", "0");
        document.body.focus();
        document.addEventListener("click", function () {
            document.body.focus();
        });
    }

    // ============================
    // LIVE STATS
    // ============================

    function updateLiveStats() {
        var status = document.getElementById("liveStatus");
        if (!status) return;

        var keys = historyDwell.length;
        var totalTime = (Date.now() - startTime) / 1000;
        if (totalTime <= 0) totalTime = 1;

        var speed = (keys / totalTime).toFixed(2);
        status.innerText = "Monitoring... | Keys: " + keys + " | Speed: " + speed;
    }

    // ============================
    // KEYDOWN
    // ============================

    document.addEventListener("keydown", function (e) {

        if (e.ctrlKey || e.altKey) return;

        lastTypingTime = Date.now();

        if (startTime === 0) startTime = Date.now();

        downTime = Date.now();

        window.timestamps.push(downTime);

        if (lastUp !== 0) {
            var diff = downTime - lastUp;
            if (diff < 1000) {
                window.flight.push(diff);
                historyFlight.push(diff);
            }
        }

        updateActivity("Typing...");
        updateLiveStats();
    });

    // ============================
    // KEYUP
    // ============================

    document.addEventListener("keyup", function (e) {

        var up = Date.now();
        var dwellTime = up - downTime;

        window.dwell.push(dwellTime);
        historyDwell.push(dwellTime);

        lastUp = up;

        if (e.key === "Backspace") window.errors++;

        updateChart(dwellTime);
    });

    // ============================
    // AUTO CHECK (DASHBOARD ONLY)
    // ============================

    if (isDashboard) {

        // Send behaviour data every 3 seconds if enough keys typed
        setInterval(function () {

            var inactiveTime = (Date.now() - lastTypingTime) / 1000;

            if (lastTypingTime === 0) {
    updateActivity("Waiting for typing...");
    return;
}

if (inactiveTime > 10) {
    updateActivity("Waiting...");
    return;
}

            if (historyDwell.length >= 20 && !isSending) {
                sendData();
            }

        }, 3000);

        // Re-verify after 30 seconds of inactivity
        setInterval(function () {

            var inactiveTime = (Date.now() - lastTypingTime) / 1000;

            if (inactiveTime > 30) {
                alert("Session expired due to inactivity.");
                window.location.href = "typing_verify.php";
            }

        }, 5000);
    }

    // ============================
    // SEND DATA
    // ============================

    function sendData() {

        if (historyDwell.length < 10) return;

        isSending = true;

        updateActivity("Analyzing...");

        var totalTime = (Date.now() - startTime) / 1000;
        if (totalTime <= 0) totalTime = 1;

        var typingSpeed = historyDwell.length / totalTime;

        fetch("../core/behaviour.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                dwell:     historyDwell,
                flight:    historyFlight,
                errors:    window.errors,
                totalTime: totalTime,
                totalKeys: historyDwell.length,
                speed:     typingSpeed
            })
        })
        .then(function (res) { return res.json(); })
        .then(function (result) {

            console.log("Behaviour:", result);

            // Not trained yet — redirect to training page, don't treat as anomaly
            if (result.error === "NOT_TRAINED") {
                updateActivity("No baseline found. Please train first.");
                if (typeof showTrainPrompt === "function") showTrainPrompt();
                isSending = false;
                return;
            }

            if (result.error) {
                updateActivity("Check skipped: " + result.error);
                isSending = false;
                return;
            }

            if (typeof updateUI === "function") {
                updateUI(result);
            }

            // Keep only last 20 samples as rolling window
            historyDwell  = historyDwell.slice(-20);
            historyFlight = historyFlight.slice(-20);
            startTime = Date.now();

            isSending = false;
        })
        .catch(function (err) {
            console.error("Behaviour fetch error:", err);
            isSending = false;
        });
    }

    // ============================
    // UI HELPERS
    // ============================

    function updateActivity(msg) {
        var log = document.getElementById("activityLog");
        if (log) {
            log.innerHTML += "<br>" + msg;
            log.scrollTop = log.scrollHeight;
        }
    }

    function updateChart(value) {
        if (!window.chart) return;

        window.chart.data.labels.push("");
        window.chart.data.datasets[0].data.push(value);

        if (window.chart.data.labels.length > 15) {
            window.chart.data.labels.shift();
            window.chart.data.datasets[0].data.shift();
        }

        window.chart.update();
    }

});
