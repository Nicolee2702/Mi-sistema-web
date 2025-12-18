<?php
require 'conexion.php';
$res = $conexion->query("SELECT * FROM reuniones ORDER BY fecha ASC");
echo '<h3>Próximas reuniones:</h3>';
while($fila = $res->fetch_assoc()):
    $fecha_edit = date("Y-m-d\TH:i", strtotime($fila['fecha']));
    $nota_js = json_encode($fila['nota']);
?>
<p id="reunion_<?= $fila['id'] ?>">
    <?= date("d/m/Y H:i", strtotime($fila['fecha'])) ?> - <?= htmlspecialchars($fila['nota']) ?>
    <span class="edit-btn" onclick="editarReunion(<?= $fila['id'] ?>, '<?= $fecha_edit ?>', <?= $nota_js ?>)">✏️</span>
    <span class="delete-btn" onclick="eliminarReunion(<?= $fila['id'] ?>)">🗑️</span>
</p>
<?php endwhile; ?>
