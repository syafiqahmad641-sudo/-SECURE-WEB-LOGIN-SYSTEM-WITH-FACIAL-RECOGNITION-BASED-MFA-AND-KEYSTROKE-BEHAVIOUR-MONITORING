<?php
session_start();

require_once "../core/telegram.php";

if (!isset($_SESSION['user_id']) || !isset($_SESSION['face_id'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['face_attempts'])) {
    $_SESSION['face_attempts'] = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Face Verification</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
    box-sizing:border-box;
    margin:0;
    padding:0;
    font-family:'Poppins',sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    overflow:hidden;

    background:
        radial-gradient(circle at top left,#0ea5e9 0%,transparent 35%),
        radial-gradient(circle at bottom right,#22c55e 0%,transparent 35%),
        #020617;

    color:#e2e8f0;
    position:relative;
}

/* ========================= */
/* BACKGROUND EFFECTS */
/* ========================= */

body::before{
    content:"";
    position:absolute;
    width:900px;
    height:900px;
    background:radial-gradient(circle,#2563eb55,transparent 70%);
    filter:blur(120px);
    animation:floatGlow 12s ease-in-out infinite alternate;
    pointer-events:none;
}

body::after{
    content:"";
    position:absolute;
    width:700px;
    height:700px;
    background:radial-gradient(circle,#22c55e33,transparent 70%);
    filter:blur(120px);
    animation:floatGlow2 15s ease-in-out infinite alternate;
    pointer-events:none;
}

@keyframes floatGlow{
    from{
        transform:translate(-150px,-100px);
    }
    to{
        transform:translate(150px,100px);
    }
}

@keyframes floatGlow2{
    from{
        transform:translate(100px,150px);
    }
    to{
        transform:translate(-100px,-150px);
    }
}

/* ========================= */
/* PARTICLES */
/* ========================= */

.particle{
    position:absolute;
    width:4px;
    height:4px;
    background:#38bdf8;
    border-radius:50%;
    opacity:0.5;
    animation:particleFloat linear infinite;
    pointer-events:none;
}

@keyframes particleFloat{
    from{
        transform:translateY(100vh);
    }
    to{
        transform:translateY(-100vh);
    }
}

/* ========================= */
/* CARD */
/* ========================= */

.card{
    position:relative;
    z-index:10;

    width:480px;
    padding:35px;

    border-radius:24px;

    background:rgba(255,255,255,0.06);

    backdrop-filter:blur(25px);

    border:1px solid rgba(255,255,255,0.12);

    box-shadow:
        0 0 40px rgba(59,130,246,0.15),
        inset 0 0 30px rgba(255,255,255,0.03);

    overflow:hidden;

    text-align:center;

    animation:fadeIn 1s ease;
}

.card::before{
    content:"";
    position:absolute;
    inset:0;
    border-radius:24px;
    padding:1px;

    background:linear-gradient(
        135deg,
        rgba(14,165,233,0.6),
        rgba(34,197,94,0.4),
        transparent
    );

    -webkit-mask:
        linear-gradient(#fff 0 0) content-box,
        linear-gradient(#fff 0 0);

    -webkit-mask-composite:xor;
    mask-composite:exclude;

    pointer-events:none;
}

@keyframes fadeIn{
    from{
        opacity:0;
        transform:translateY(20px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}

/* ========================= */
/* LOGO */
/* ========================= */

.logo{
    width:80px;
    height:80px;

    margin:0 auto 18px;

    border-radius:50%;

    display:flex;
    justify-content:center;
    align-items:center;

    background:linear-gradient(135deg,#0ea5e9,#22c55e);

    box-shadow:
        0 0 25px rgba(14,165,233,0.5),
        0 0 40px rgba(34,197,94,0.3);

    font-size:34px;
}

/* ========================= */
/* TEXT */
/* ========================= */

h2{
    color:#f8fafc;
    font-size:28px;
    margin-bottom:8px;
}

.subtitle{
    color:#94a3b8;
    font-size:13px;
    margin-bottom:20px;
    line-height:1.6;
}

/* ========================= */
/* VIDEO */
/* ========================= */

.video-wrap{
    position:relative;
    width:100%;
    border-radius:18px;
    overflow:hidden;
    background:#0f172a;
    margin-bottom:18px;

    border:1px solid rgba(255,255,255,0.08);

    box-shadow:
        inset 0 0 25px rgba(0,0,0,0.4),
        0 0 25px rgba(14,165,233,0.08);
}

#video{
    width:100%;
    display:block;
    transform:scaleX(-1);
}

/* ========================= */
/* SCAN LINE */
/* ========================= */

.scan-line{
    position:absolute;
    top:0;
    left:0;
    right:0;

    height:3px;

    background:#22c55e;

    box-shadow:
        0 0 12px #22c55e,
        0 0 25px #22c55e;

    animation:scanMove 2s linear infinite;

    display:none;
}

@keyframes scanMove{
    0%{
        top:0%;
    }

    100%{
        top:100%;
    }
}

/* ========================= */
/* STATUS */
/* ========================= */

#statusBar{
    font-size:13px;

    padding:12px 14px;

    border-radius:12px;

    background:rgba(255,255,255,0.06);

    margin-bottom:14px;

    min-height:44px;

    line-height:1.6;

    color:#cbd5e1;
}

/* ========================= */
/* ATTEMPTS */
/* ========================= */

.dots{
    margin-bottom:15px;
    font-size:18px;
    letter-spacing:4px;
}

/* ========================= */
/* BUTTON */
/* ========================= */

button{
    width:100%;

    padding:14px;

    border:none;
    border-radius:14px;

    background:linear-gradient(
        135deg,
        #22c55e,
        #0ea5e9
    );

    color:white;

    font-size:15px;
    font-weight:600;

    cursor:pointer;

    position:relative;

    overflow:hidden;

    transition:0.35s ease;
}

button:hover:not(:disabled){

    transform:translateY(-2px) scale(1.02);

    box-shadow:
        0 0 25px rgba(34,197,94,0.45),
        0 0 40px rgba(14,165,233,0.25);
}

button::before{
    content:"";
    position:absolute;
    top:0;
    left:-100%;

    width:100%;
    height:100%;

    background:linear-gradient(
        90deg,
        transparent,
        rgba(255,255,255,0.3),
        transparent
    );

    transition:0.6s;
}

button:hover::before{
    left:100%;
}

button:disabled{
    opacity:0.5;
    cursor:not-allowed;
    transform:none;
}

/* ========================= */
/* ERROR */
/* ========================= */

.error{
    color:#f87171;
    font-size:13px;
    margin-top:12px;
}

/* ========================= */
/* BADGES */
/* ========================= */

.badges{
    display:flex;
    justify-content:center;
    gap:10px;
    margin-top:18px;
    flex-wrap:wrap;
}

.badge{
    padding:6px 10px;
    border-radius:999px;

    background:rgba(255,255,255,0.06);

    border:1px solid rgba(255,255,255,0.08);

    font-size:11px;
    color:#cbd5e1;
}

/* ========================= */
/* MOBILE */
/* ========================= */

@media(max-width:520px){

    .card{
        width:92%;
        padding:28px;
    }

    h2{
        font-size:24px;
    }
}

</style>
</head>

<body>

<div class="particle" style="left:10%; animation-duration:18s;"></div>
<div class="particle" style="left:25%; animation-duration:15s;"></div>
<div class="particle" style="left:40%; animation-duration:20s;"></div>
<div class="particle" style="left:55%; animation-duration:17s;"></div>
<div class="particle" style="left:70%; animation-duration:22s;"></div>
<div class="particle" style="left:85%; animation-duration:16s;"></div>

<div class="card">

<div class="logo">🧠</div>

<h2>Face Verification</h2>

<div class="subtitle">
Facial Recognition Authentication
</div>

<div class="video-wrap">

    <video id="video" autoplay playsinline muted></video>

    <canvas id="canvas" style="display:none;"></canvas>

    <div class="scan-line" id="scanLine"></div>

</div>

<div id="statusBar">
Camera starting...
</div>

<div class="dots" id="attemptDots">
<?php
    $attempts = (int) $_SESSION['face_attempts'];

    for ($i = 0; $i < 3; $i++) {
        echo $i < $attempts ? '🔴' : '⚪';
    }
?>
</div>

<button id="scanBtn" disabled onclick="startScan()">
Scan Face
</button>

<div class="error" id="errorMsg"></div>

<div class="badges">
<div class="badge">Facial Recognition</div>
<div class="badge">Live Detection</div>
<div class="badge">Secure MFA</div>
</div>

</div>

<script>

var video       = document.getElementById('video');
var canvas      = document.getElementById('canvas');
var statusBar   = document.getElementById('statusBar');
var scanLine    = document.getElementById('scanLine');
var scanBtn     = document.getElementById('scanBtn');
var errorMsg    = document.getElementById('errorMsg');

var stream      = null;
var scanning    = false;

var maxAttempts = 3;

var attempts = <?php echo (int) $_SESSION['face_attempts']; ?>;

// =========================
// START CAMERA
// =========================

navigator.mediaDevices.getUserMedia({
    video: {
        facingMode:'user',
        width:{ ideal:640 },
        height:{ ideal:480 }
    },
    audio:false
})

.then(function(s){

    stream = s;

    video.srcObject = s;

    video.play();

    statusBar.textContent =
        'Camera ready. Click "Scan Face" when ready.';

    scanBtn.disabled = false;
})

.catch(function(err){

    statusBar.textContent =
        'Camera error: ' + err.message;

    errorMsg.textContent =
        'Cannot access webcam. Please allow permission.';
});

// =========================
// CAPTURE FRAME
// =========================

function captureFrame(){

    canvas.width  = video.videoWidth  || 640;
    canvas.height = video.videoHeight || 480;

    var ctx = canvas.getContext('2d');

    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);

    ctx.drawImage(
        video,
        0,
        0,
        canvas.width,
        canvas.height
    );

    return canvas.toDataURL('image/jpeg',0.92);
}

// =========================
// START SCAN
// =========================

function startScan(){

    if(scanning) return;

    scanning = true;

    errorMsg.textContent = '';

    scanBtn.disabled = true;

    scanLine.style.display = 'block';

    statusBar.textContent =
        'Scanning... hold still';

    setTimeout(function(){

        var imageData = captureFrame();

        statusBar.textContent =
            'Analyzing face...';

        fetch('face_scan.php',{

            method:'POST',

            headers:{
                'Content-Type':'application/json'
            },

            body:JSON.stringify({
                image:imageData
            })
        })

        .then(function(res){
            return res.json();
        })

        .then(function(data){

            scanLine.style.display = 'none';

            if(data.result === 'OK'){

                statusBar.textContent =
                    '✅ Face verified! Redirecting...';

                if(stream){
                    stream.getTracks().forEach(function(t){
                        t.stop();
                    });
                }

                setTimeout(function(){
                    window.location.href =
                        'typing_verify.php';
                },800);

            }

            else if(data.result === 'LOCKED'){

                statusBar.textContent =
                    '❌ Too many failed attempts';

                if(stream){
                    stream.getTracks().forEach(function(t){
                        t.stop();
                    });
                }

                setTimeout(function(){
                    window.location.href =
                        'login.php?face=failed';
                },1500);

            }

            else{

                attempts =
                    data.attempt || (attempts + 1);

                updateDots();

                var reason =
                    data.message || 'Face not matched';

                errorMsg.textContent =
                    reason + ' (' + attempts + '/3)';

                statusBar.textContent =
                    'Try again in better lighting.';

                scanning = false;

                scanBtn.disabled = false;
            }
        })

        .catch(function(err){

            scanLine.style.display = 'none';

            statusBar.textContent =
                'Scan failed. Try again.';

            errorMsg.textContent =
                err.message || 'Network error';

            scanning = false;

            scanBtn.disabled = false;
        });

    },2000);
}

// =========================
// UPDATE DOTS
// =========================

function updateDots(){

    var html = '';

    for(var i = 0; i < 3; i++){

        html +=
            i < attempts
            ? '🔴'
            : '⚪';
    }

    document.getElementById(
        'attemptDots'
    ).innerHTML = html;
}

</script>

</body>
</html>