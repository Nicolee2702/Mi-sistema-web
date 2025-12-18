// Simulación del login
document.getElementById('loginForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    console.log('Intento de inicio de sesión con:', { email, password });
    alert('Inicio de sesión simulado.');
});

