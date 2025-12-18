<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sesión cerrada</title>
<style>
    
    body {
        background-image: url('ie.png'); /* Pon aquí la misma imagen de fondo que usas en index.php */
        background-size: cover;
        background-position: center;
        font-family: 'Poppins', sans-serif;
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0;
    }

    .mensaje {
        background-color: rgba(163,0,0,0.9); /* fondo rojo semitransparente */
        color: white;
        padding: 30px 50px;
        border-radius: 12px;
        text-align: center;
        font-size: 1.3em;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }

    .mensaje button {
        margin-top: 20px;
        padding: 10px 25px;
        border: none;
        border-radius: 8px;
        background-color: white;
        color: #a30000;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s;
    }

    .mensaje button:hover {
        background-color: #0a0a0aff;
        transform: translateY(-2px);
    }
</style>
</head>
<body>

<div class="mensaje">
     Has cerrado sesión correctamente.
    <br>
    <button onclick="window.location.href='login.php'">Ir al login</button>
</div>

</body>
</html>
