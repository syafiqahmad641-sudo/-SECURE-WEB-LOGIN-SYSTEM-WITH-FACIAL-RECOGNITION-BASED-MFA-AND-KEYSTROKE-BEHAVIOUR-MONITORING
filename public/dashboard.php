<?php
session_start();

// 🔥 MUST LOGIN
if (!isset($_SESSION['user_id'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// 🔥 MUST PASS FACE
if (!isset($_SESSION['face_verified']) || $_SESSION['face_verified'] !== true) {
    header("Location: face_verify.php");
    exit;
}

// 🔥 MUST PASS TYPING
if (!isset($_SESSION['typing_verified']) || $_SESSION['typing_verified'] !== true) {
    header("Location: typing_verify.php");
    exit;
}

$userId = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Secure Workspace</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}

body{
    background:
        radial-gradient(circle at top left, rgba(14,165,233,0.12), transparent 30%),
        radial-gradient(circle at bottom right, rgba(59,130,246,0.12), transparent 30%),
        #020617;

    color:#e2e8f0;
    overflow:hidden;
}

/* ========================= */
/* LAYOUT */
/* ========================= */

.container{
    display:grid;
    grid-template-columns:270px 1fr;
    height:100vh;
}

/* ========================= */
/* SIDEBAR */
/* ========================= */

.sidebar{

    background:rgba(15,23,42,0.88);

    backdrop-filter:blur(25px);

    border-right:1px solid rgba(255,255,255,0.05);

    padding:28px 20px;

    display:flex;
    flex-direction:column;
    justify-content:space-between;
}

.logo{
    margin-bottom:35px;
}

.logo h2{
    font-size:28px;
    font-weight:700;
    color:#38bdf8;
}

.logo p{
    color:#64748b;
    font-size:12px;
    margin-top:6px;
}

.nav{
    display:flex;
    flex-direction:column;
    gap:12px;
}

.nav a{

    text-decoration:none;

    color:#94a3b8;

    padding:14px 16px;

    border-radius:14px;

    transition:0.3s ease;

    display:flex;
    align-items:center;
    gap:12px;

    font-size:14px;
    font-weight:500;
}

.nav a:hover{

    background:rgba(59,130,246,0.12);

    color:#fff;

    transform:translateX(4px);

    box-shadow:0 0 20px rgba(59,130,246,0.15);
}

.active{

    background:linear-gradient(
        135deg,
        rgba(59,130,246,0.25),
        rgba(14,165,233,0.15)
    );

    border:1px solid rgba(59,130,246,0.18);

    color:#fff !important;
}

/* ========================= */
/* MAIN */
/* ========================= */

.main{
    padding:30px;
    overflow-y:auto;
}

/* ========================= */
/* TOPBAR */
/* ========================= */

.topbar{

    display:flex;
    justify-content:space-between;
    align-items:center;

    margin-bottom:30px;
}

.topbar h1{
    font-size:30px;
    font-weight:700;
}

.topbar p{
    color:#94a3b8;
    margin-top:6px;
}

.protected{

    padding:10px 16px;

    border-radius:12px;

    background:rgba(34,197,94,0.15);

    border:1px solid rgba(34,197,94,0.2);

    color:#22c55e;

    font-size:13px;

    animation:pulse 2s infinite;
}

@keyframes pulse{

    0%{
        box-shadow:0 0 0 rgba(34,197,94,0.3);
    }

    50%{
        box-shadow:0 0 18px rgba(34,197,94,0.35);
    }

    100%{
        box-shadow:0 0 0 rgba(34,197,94,0.3);
    }
}

/* ========================= */
/* QUICK STATS */
/* ========================= */

.stats{

    display:grid;

    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));

    gap:18px;

    margin-bottom:24px;
}

.stat-card{

    background:rgba(255,255,255,0.05);

    border:1px solid rgba(255,255,255,0.08);

    border-radius:20px;

    padding:22px;

    backdrop-filter:blur(20px);

    transition:0.3s ease;
}

.stat-card:hover{

    transform:translateY(-5px);

    box-shadow:0 0 30px rgba(59,130,246,0.15);
}

.stat-card h3{

    font-size:14px;

    color:#94a3b8;

    margin-bottom:12px;
}

.stat-card h2{

    font-size:28px;

    font-weight:700;
}

.stat-card p{

    margin-top:10px;

    font-size:13px;

    color:#64748b;
}

/* ========================= */
/* GRID */
/* ========================= */

.grid{

    display:grid;

    grid-template-columns:2fr 1fr;

    gap:22px;
}

/* ========================= */
/* CARD */
/* ========================= */

.card{

    background:rgba(255,255,255,0.05);

    border:1px solid rgba(255,255,255,0.08);

    border-radius:22px;

    padding:24px;

    backdrop-filter:blur(20px);

    position:relative;

    overflow:hidden;
}

.card::before{

    content:"";

    position:absolute;

    width:180px;
    height:180px;

    background:rgba(59,130,246,0.06);

    border-radius:50%;

    top:-80px;
    right:-80px;
}

.card h3{

    margin-bottom:18px;

    font-size:20px;
}

/* ========================= */
/* ACTIVITY */
/* ========================= */

.activity{

    display:flex;
    flex-direction:column;
    gap:14px;
}

.activity-item{

    padding:14px;

    border-radius:14px;

    background:rgba(255,255,255,0.03);

    border:1px solid rgba(255,255,255,0.05);

    font-size:14px;

    color:#cbd5e1;
}

.activity-item span{

    display:block;

    color:#64748b;

    margin-top:5px;

    font-size:12px;
}

/* ========================= */
/* STATUS */
/* ========================= */

.status-box{

    margin-top:18px;

    padding:15px;

    border-radius:14px;

    display:flex;

    align-items:center;

    gap:12px;

    font-weight:500;
}

.status-normal{

    background:rgba(34,197,94,0.15);

    border:1px solid rgba(34,197,94,0.2);

    color:#22c55e;
}

.status-warning{

    background:rgba(239,68,68,0.15);

    border:1px solid rgba(239,68,68,0.2);

    color:#f87171;
}

/* ========================= */
/* PROGRESS */
/* ========================= */

.progress{

    width:100%;

    height:10px;

    margin-top:18px;

    background:rgba(255,255,255,0.08);

    border-radius:20px;

    overflow:hidden;
}

#confidenceBar{

    width:0%;

    height:100%;

    background:linear-gradient(90deg,#22c55e,#38bdf8);

    border-radius:20px;

    transition:0.4s ease;
}

/* ========================= */
/* LOG */
/* ========================= */

.log{

    margin-top:18px;

    background:rgba(255,255,255,0.03);

    border-radius:14px;

    padding:14px;

    font-size:13px;

    color:#94a3b8;

    max-height:170px;

    overflow:auto;
}

/* ========================= */
/* CHART */
/* ========================= */

canvas{
    margin-top:12px;
}

/* ========================= */
/* MOBILE */
/* ========================= */

@media(max-width:950px){

    .container{
        grid-template-columns:1fr;
    }

    .sidebar{
        display:none;
    }

    .grid{
        grid-template-columns:1fr;
    }
}

</style>

</head>

<body>

<div class="container">

<!-- SIDEBAR -->
<div class="sidebar">

    <div>

        <div class="logo">

            <h2>🛡 SecureSys</h2>

            <p>
                Adaptive MFA Workspace
            </p>

        </div>

        <div class="nav">

            <a href="#" class="active">
                📊 Dashboard
            </a>

            <a href="#">
                👤 My Profile
            </a>

            <a href="#">
                🔔 Notifications
            </a>

            <a href="#">
                📁 Secure Documents
            </a>

            <a href="train_typing.php">
                ⌨ Train Behaviour
            </a>

            <a href="#">
                🛡 Security Activity
            </a>

            <a href="logout.php">
                🚪 Logout
            </a>

        </div>

    </div>

    <div style="font-size:12px;color:#64748b;">
        Secure Session Active
    </div>

</div>

<!-- MAIN -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">

        <div>

            <h1>
                Secure Workspace
            </h1>

            <p>
                Welcome back, User
                <?php echo htmlspecialchars($userId); ?>
            </p>

        </div>

        <div class="protected">
            🟢 Protected by Adaptive MFA
        </div>

    </div>

    <!-- STATS -->
    <div class="stats">

        <div class="stat-card">

            <h3>Authentication Status</h3>

            <h2>Verified</h2>

            <p>Password + Face + Behaviour</p>

        </div>

        <div class="stat-card">

            <h3>Security Level</h3>

            <h2>High</h2>

            <p>Continuous monitoring active</p>

        </div>

        <div class="stat-card">

            <h3>Session Status</h3>

            <h2>Secure</h2>

            <p>Adaptive protection enabled</p>

        </div>

    </div>

    <!-- MAIN GRID -->
    <div class="grid">

        <!-- LEFT -->
        <div class="card">

            <h3>
                📈 Behaviour Analytics
            </h3>

            <div class="status-box status-normal" id="statusBox">

                <span id="statusIcon">
                    ✔
                </span>

                <span id="liveStatus">
                    Monitoring User Behaviour...
                </span>

            </div>

            <div class="progress">
                <div id="confidenceBar"></div>
            </div>

            <div class="log" id="activityLog">

                Secure monitoring initialized...

            </div>

            <canvas id="chart"></canvas>

        </div>

        <!-- RIGHT -->
        <div class="card">

            <h3>
                🔒 Secure Activity
            </h3>

            <div class="activity">

                <div class="activity-item">

                    Face verification completed successfully

                    <span>
                        Identity verified
                    </span>

                </div>

                <div class="activity-item">

                    Behaviour authentication active

                    <span>
                        Continuous keystroke monitoring enabled
                    </span>

                </div>

                <div class="activity-item">

                    Secure session initialized

                    <span>
                        Threat detection running
                    </span>

                </div>

                <div class="activity-item">

                    Adaptive MFA protection enabled

                    <span>
                        Telegram alert system connected
                    </span>

                </div>

            </div>

        </div>

    </div>

</div>

</div>

<script>

let verificationAlertShown = false;

var ctx = document.getElementById('chart');

window.chart = new Chart(ctx, {

    type: 'line',

    data: {

        labels: [],

        datasets: [{

            label: 'Dwell Time (ms)',

            data: [],

            borderColor: '#38bdf8',

            tension: 0.4,

            fill: false
        }]
    },

    options: {

        responsive:true,

        animation:false,

        plugins:{

            legend:{

                labels:{
                    color:'#cbd5e1'
                }
            }
        },

        scales:{

            x:{
                ticks:{
                    color:'#94a3b8'
                },
                grid:{
                    color:'rgba(255,255,255,0.05)'
                }
            },

            y:{
                beginAtZero:true,

                ticks:{
                    color:'#94a3b8'
                },

                grid:{
                    color:'rgba(255,255,255,0.05)'
                }
            }
        }
    }
});

// Called by keystroke_test.js when behaviour.php returns NOT_TRAINED
function showTrainPrompt() {

    var log  = document.getElementById("activityLog");
    var box  = document.getElementById("statusBox");
    var text = document.getElementById("liveStatus");
    var icon = document.getElementById("statusIcon");

    if (log) {
        log.innerHTML += "<br>Typing baseline not detected.";
    }

    if (box) {
        box.className = "status-box status-warning";
    }

    if (text) {
        text.innerText = "Training Required";
    }

    if (icon) {
        icon.innerText = "⚠";
    }

    setTimeout(function () {

        if (confirm("Typing baseline not found. Open training page now?")) {

            window.location.href = "train_typing.php";
        }

    }, 2000);
}

// Called by keystroke_test.js with behaviour result
function updateUI(data) {

    var box  = document.getElementById("statusBox");
    var text = document.getElementById("liveStatus");
    var icon = document.getElementById("statusIcon");
    var bar  = document.getElementById("confidenceBar");
    var log  = document.getElementById("activityLog");

    var percent = Math.round(data.score || 0);

    if (bar) {
        bar.style.width = percent + "%";
    }

    if (log) {

        log.innerHTML +=
            "<br>Behaviour score: " + percent + "%";
    }

    if (percent >= 60) {

        if (box) {
            box.className = "status-box status-normal";
        }

        if (text) {
            text.innerText = "Normal Behaviour";
        }

        if (icon) {
            icon.innerText = "✔";
        }

        if (bar) {

            bar.style.background =
                "linear-gradient(90deg,#22c55e,#38bdf8)";
        }

    } else {

        if (box) {
            box.className = "status-box status-warning";
        }

        if (text) {
            text.innerText = "Suspicious Behaviour";
        }

        if (icon) {
            icon.innerText = "🚨";
        }

        if (bar) {

            bar.style.background =
                "linear-gradient(90deg,#ef4444,#f97316)";
        }

if (!verificationAlertShown) {

    verificationAlertShown = true;

    alert(
        "Suspicious behaviour detected.\n\n" +
        "Telegram verification has been sent.\n" +
        "Please confirm your identity."
    );
}
    }

    if (window.chart) {

        window.chart.data.labels.push("K");

        window.chart.data.datasets[0].data.push(
            data.avgDwell || 0
        );

        if (window.chart.data.labels.length > 15) {

            window.chart.data.labels.shift();

            window.chart.data.datasets[0].data.shift();
        }

        window.chart.update();
    }
}

</script>

<script>

setInterval(function () {

    fetch("session_check.php")

    .then(response => response.json())

    .then(data => {

        if (data.logout === true) {

            alert(data.message);

            window.location.href = "login.php";
        }
    })

    .catch(error => console.log(error));

}, 3000);

</script>

<script src="keystroke_test.js"></script>

</body>
</html>