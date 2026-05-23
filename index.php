<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
<title>REPARAMOVIL</title>
<style>
body{
    margin:0;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:linear-gradient(135deg,#0f172a,#020617);
    font-family:'Segoe UI';
}
.box{
    background:#111827;
    padding:40px;
    border-radius:15px;
    width:320px;
    box-shadow:0 0 30px rgba(0,255,195,0.2);
}
h2{color:#00ffc3;text-align:center;}
input{
    width:100%;padding:12px;margin:10px 0;
    background:#020617;color:white;border:none;border-radius:8px;
}
button{
    width:100%;padding:12px;
    background:#00ffc3;border:none;border-radius:25px;
    font-weight:bold;cursor:pointer;
}
.error{color:red;text-align:center;}
</style>
</head>
<body>

<div class="box">
<h2>⚡ REPARAMOVIL</h2>

<?php if(isset($_GET['error'])) echo "<div class='error'>Credenciales incorrectas</div>"; ?>

<form action="login.php" method="POST">
<input name="correo" type="email" placeholder="Correo" required>
<input name="password" type="password" placeholder="Contraseña" required>
<button name="login">Entrar</button>
</form>

</div>

</body>
</html>