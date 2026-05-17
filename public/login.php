<?php
session_start();

require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../config/database.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $_SESSION = [];

    $inputUserId = $_POST['user_id'] ?? '';
    $password    = $_POST['password'] ?? '';

    if ($inputUserId === '' || $password === '') {

        $error = "User ID and Password are required.";

    } else {

        $result = loginUser($inputUserId, $password);

        if ($result['status'] === 'SUCCESS') {

            $_SESSION['face_verified']   = false;
            $_SESSION['typing_verified'] = false;

            header("Location: face_verify.php");
            exit;

        } elseif ($result['status'] === 'LOCKED') {

            $error = "Account temporarily locked. Try again later.";

        } else {

            $error = "Invalid User ID or Password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Secure Login</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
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
    position:relative;
}

/* ========================= */
/* BACKGROUND GLOW */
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
/* FLOATING PARTICLES */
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
/* LOGIN CARD */
/* ========================= */

.card{
    position:relative;
    z-index:10;

    width:420px;
    padding:40px;
    border-radius:24px;

    background:rgba(255,255,255,0.06);

    backdrop-filter:blur(25px);

    border:1px solid rgba(255,255,255,0.12);

    box-shadow:
        0 0 40px rgba(59,130,246,0.15),
        inset 0 0 30px rgba(255,255,255,0.03);

    overflow:hidden;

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
/* TITLES */
/* ========================= */

h2{
    text-align:center;
    color:#f8fafc;
    font-size:28px;
    font-weight:600;
    margin-bottom:8px;
}

.subtitle{
    text-align:center;
    color:#94a3b8;
    font-size:13px;
    margin-bottom:28px;
    line-height:1.5;
}

/* ========================= */
/* INPUTS */
/* ========================= */

.input-group{
    position:relative;
    margin-bottom:18px;
}

input{
    width:100%;
    padding:14px 16px;
    border:none;
    border-radius:14px;

    background:rgba(255,255,255,0.08);

    color:white;

    outline:none;

    transition:0.3s ease;

    font-size:14px;
}

input::placeholder{
    color:#94a3b8;
}

input:focus{
    background:rgba(255,255,255,0.12);

    box-shadow:
        0 0 0 2px rgba(34,197,94,0.3),
        0 0 20px rgba(34,197,94,0.2);

    transform:translateY(-2px);
}

.toggle{
    position:absolute;
    right:14px;
    top:50%;
    transform:translateY(-50%);
    cursor:pointer;
    color:#94a3b8;
    font-size:15px;
    user-select:none;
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

    font-weight:600;
    font-size:15px;

    cursor:pointer;

    position:relative;

    overflow:hidden;

    transition:0.35s ease;
}

button:hover{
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

/* ========================= */
/* ALERT */
/* ========================= */

.alert{
    margin-bottom:18px;
    padding:12px;

    border-radius:12px;

    background:rgba(239,68,68,0.12);

    border:1px solid rgba(239,68,68,0.25);

    color:#fca5a5;

    font-size:13px;

    text-align:center;
}

/* ========================= */
/* STATUS */
/* ========================= */

.status{
    margin-top:22px;
    text-align:center;
    font-size:12px;
    color:#64748b;
}

.status span{
    color:#22c55e;
    font-weight:600;
}

/* ========================= */
/* SECURITY BADGES */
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

@media(max-width:500px){

    .card{
        width:92%;
        padding:30px;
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

<div class="logo">🔐</div>

<h2>Secure Access</h2>

<div class="subtitle">
Multi-Factor Authentication System
</div>

<?php if ($error): ?>
<div class="alert">
<?php echo $error; ?>
</div>
<?php endif; ?>

<form method="POST">

<div class="input-group">
<input
    type="number"
    name="user_id"
    placeholder="Enter User ID"
    required
>
</div>

<div class="input-group">
<input
    type="password"
    id="password"
    name="password"
    placeholder="Enter Password"
    required
>

<span class="toggle" onclick="togglePassword()">
👁
</span>
</div>

<button type="submit">
Login Securely
</button>

</form>

<div class="badges">
<div class="badge">Face Recognition</div>
<div class="badge">Keystroke Detection</div>
<div class="badge">Real-Time Alerts</div>
</div>

<div class="status">
System Status:
<span>Protected</span>
</div>

</div>

<script>

function togglePassword(){

    const pass = document.getElementById("password");

    pass.type =
        pass.type === "password"
        ? "text"
        : "password";
}

</script>

</body>
</html>