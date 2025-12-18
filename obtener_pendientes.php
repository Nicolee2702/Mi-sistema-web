<?php
include("conexion.php");

$pendientes = $conexion->query("SELECT id, nombre_tutor, cargo, gradoSeccion, email_tutor FROM notificaciones2 WHERE estado='pendiente' ORDER BY fecha_creacion DESC");

if($pendientes->num_rows > 0): ?>
    <h2>Solicitudes Pendientes</h2>
    <?php while($fila = $pendientes->fetch_assoc()): ?>
    <div class="solicitud-card" id="sol-<?= $fila['id'] ?>">
        <div class="solicitud-info">
            <p class="solicitud-nombre"><?= htmlspecialchars($fila['nombre_tutor']) ?></p>
            <p class="solicitud-detalles"><?= htmlspecialchars($fila['cargo']) ?> - <?= htmlspecialchars($fila['gradoSeccion']) ?></p>
            <p class="solicitud-detalles">Email: <?= htmlspecialchars($fila['email_tutor']) ?></p>
        </div>
        <div class="solicitud-botones">
            <button class="aceptar" onclick="decidir(<?= $fila['id'] ?>,'aceptado')">Aceptar</button>
            <button class="rechazar" onclick="decidir(<?= $fila['id'] ?>,'rechazado')">Rechazar</button>
        </div>
    </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="sin-solicitudes">
        <p>No hay solicitudes pendientes.</p>
    </div>
<?php endif; ?>