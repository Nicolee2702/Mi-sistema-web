<?php
session_start();

echo "<h2>🔍 DIAGNÓSTICO CORREGIDO - Registro Administrador</h2>";

// 1. Incluir conexión y verificar
echo "<h3>1. Conexión a Base de Datos</h3>";
include("Conexion.php");

if ($conexion) {
    echo "✅ Conexión establecida<br>";
    echo "Host info: " . $conexion->host_info . "<br>";
    
    // Obtener base de datos actual de otra forma
    $result = $conexion->query("SELECT DATABASE() as db");
    $row = $result->fetch_assoc();
    echo "Base de datos: " . $row['db'] . "<br>";
} else {
    echo "❌ ERROR: No hay conexión<br>";
    echo "Error: " . mysqli_connect_error() . "<br>";
    exit;
}

// 2. Verificar tabla datos1
echo "<h3>2. Verificar tabla datos1</h3>";
$result = $conexion->query("SHOW TABLES LIKE 'datos1'");
if ($result && $result->num_rows > 0) {
    echo "✅ Tabla 'datos1' existe<br>";
} else {
    echo "❌ ERROR: Tabla 'datos1' NO existe<br>";
    echo "Tablas disponibles:<br>";
    $result_tables = $conexion->query("SHOW TABLES");
    while($row = $result_tables->fetch_array()) {
        echo "- " . $row[0] . "<br>";
    }
    exit;
}

// 3. Ver estructura de la tabla
echo "<h3>3. Estructura de la tabla datos1</h3>";
$result = $conexion->query("DESCRIBE datos1");
if ($result) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background:#f2f2f2;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Error al obtener estructura: " . $conexion->error . "<br>";
}

// 4. Contar registros actuales
echo "<h3>4. Registros actuales en datos1</h3>";
$result = $conexion->query("SELECT COUNT(*) as total FROM datos1");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Total registros: " . $row['total'] . "<br>";
} else {
    echo "❌ Error al contar registros: " . $conexion->error . "<br>";
}

// 5. Ver últimos 10 registros
echo "<h3>5. Últimos 10 registros</h3>";
$result = $conexion->query("SELECT id, email, cargo, activo, fecha_registro FROM datos1 ORDER BY id DESC LIMIT 10");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background:#f2f2f2;'><th>ID</th><th>Email</th><th>Cargo</th><th>Activo</th><th>Fecha</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . htmlspecialchars($row['cargo']) . "</td>";
        echo "<td>" . $row['activo'] . "</td>";
        echo "<td>" . $row['fecha_registro'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No hay registros o error: " . $conexion->error . "<br>";
}

// 6. Ver todos los valores de cargo únicos
echo "<h3>6. Valores únicos de 'cargo' en la base de datos</h3>";
$result = $conexion->query("SELECT DISTINCT cargo, COUNT(*) as cantidad FROM datos1 GROUP BY cargo ORDER BY cargo");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background:#f2f2f2;'><th>Cargo</th><th>Cantidad</th><th>Longitud</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['cargo']) . "</td>";
        echo "<td>" . $row['cantidad'] . "</td>";
        echo "<td>" . strlen($row['cargo']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No hay valores de cargo registrados<br>";
}

// 7. PRUEBA DIRECTA - Insertar Administrador
echo "<h3>7. 🔥 PRUEBA DIRECTA - Insertar Administrador</h3>";

if (isset($_POST['probar_insert'])) {
    echo "<div style='background:#e8f4f8; padding:15px; border:1px solid #ccc; margin:10px 0;'>";
    echo "<h4>Ejecutando prueba de inserción...</h4>";
    
    // Generar email único
    $email = 'admin_test_' . time() . '@ugelilo.edu.pe';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $nombre = 'Administrador Test';
    $celular = '999888777';
    $cargo = 'Administrador(a)';  // <- Valor EXACTO que debe guardarse
    $gradoSeccion = 'Todos los grados';
    $activo = 1;
    
    echo "Datos a insertar:<br>";
    echo "<strong>Email:</strong> " . $email . "<br>";
    echo "<strong>Cargo:</strong> '" . $cargo . "' (longitud: " . strlen($cargo) . ")<br>";
    echo "<strong>Activo:</strong> " . $activo . "<br>";
    
    // Preparar y ejecutar INSERT
    $sql = "INSERT INTO datos1 (email, password, nombre_completo, celular, cargo, grado_seccion, activo) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conexion->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssssssi", $email, $password, $nombre, $celular, $cargo, $gradoSeccion, $activo);
        
        if ($stmt->execute()) {
            $insert_id = $stmt->insert_id;
            echo "<div style='color:green; font-weight:bold; padding:10px; background:#d4edda; border:1px solid #c3e6cb;'>";
            echo "✅ INSERT EXITOSO!<br>";
            echo "ID insertado: " . $insert_id . "<br>";
            echo "</div>";
            
            // Verificar qué se guardó realmente
            echo "<h4>Verificando datos guardados...</h4>";
            $sql_check = "SELECT * FROM datos1 WHERE id = ?";
            $stmt_check = $conexion->prepare($sql_check);
            $stmt_check->bind_param("i", $insert_id);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            $row_check = $result_check->fetch_assoc();
            
            echo "Datos guardados en BD:<br>";
            echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
            foreach ($row_check as $key => $value) {
                echo "<tr>";
                echo "<td><strong>" . $key . "</strong></td>";
                echo "<td>" . htmlspecialchars($value) . "</td>";
                echo "<td>longitud: " . strlen($value) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Verificación especial del campo "cargo"
            echo "<h4>Análisis del campo 'cargo':</h4>";
            $cargo_guardado = $row_check['cargo'];
            echo "Valor guardado: '" . htmlspecialchars($cargo_guardado) . "'<br>";
            echo "Longitud: " . strlen($cargo_guardado) . " caracteres<br>";
            echo "¿Es igual a 'Administrador(a)'? ";
            if ($cargo_guardado === 'Administrador(a)') {
                echo "<span style='color:green; font-weight:bold;'>✅ SÍ</span><br>";
            } else {
                echo "<span style='color:red; font-weight:bold;'>❌ NO</span><br>";
                echo "Comparación byte por byte:<br>";
                for ($i = 0; $i < max(strlen($cargo_guardado), strlen('Administrador(a)')); $i++) {
                    $char1 = isset($cargo_guardado[$i]) ? ord($cargo_guardado[$i]) : 'N/A';
                    $char2 = isset('Administrador(a)'[$i]) ? ord('Administrador(a)'[$i]) : 'N/A';
                    echo "Posición $i: BD=" . $char1 . " ('" . ($cargo_guardado[$i] ?? '') . "') vs Esperado=" . $char2 . " ('" . ('Administrador(a)'[$i] ?? '') . "')<br>";
                }
            }
            
            $stmt_check->close();
        } else {
            echo "<div style='color:red; font-weight:bold; padding:10px; background:#f8d7da; border:1px solid #f5c6cb;'>";
            echo "❌ ERROR EN INSERT: " . $stmt->error . "<br>";
            echo "</div>";
        }
        $stmt->close();
    } else {
        echo "<div style='color:red; font-weight:bold; padding:10px; background:#f8d7da; border:1px solid #f5c6cb;'>";
        echo "❌ ERROR PREPARING STATEMENT: " . $conexion->error . "<br>";
        echo "</div>";
    }
    
    echo "</div>";
}

// Formulario para probar inserción
echo "<form method='POST' style='background:#f8f9fa; padding:15px; border:2px solid #007bff; margin:15px 0;'>";
echo "<h4>Prueba de Inserción Manual</h4>";
echo "<input type='hidden' name='probar_insert' value='1'>";
echo "<button type='submit' style='background:#007bff; color:white; padding:12px 24px; border:none; border-radius:5px; font-size:16px; cursor:pointer;'>";
echo "🚀 EJECUTAR PRUEBA DE INSERCIÓN";
echo "</button>";
echo "<p style='color:#666; font-size:12px; margin-top:5px;'>Esto insertará un registro de prueba con cargo 'Administrador(a)'</p>";
echo "</form>";

// 8. Verificar collation/encoding
echo "<h3>8. Verificar encoding de la tabla</h3>";
$result = $conexion->query("SHOW TABLE STATUS LIKE 'datos1'");
if ($result && $row = $result->fetch_assoc()) {
    echo "Collation de la tabla: " . $row['Collation'] . "<br>";
    echo "Engine: " . $row['Engine'] . "<br>";
}

// 9. Verificar collation de columna específica
echo "<h3>9. Verificar collation de columna 'cargo'</h3>";
$result = $conexion->query("SHOW FULL COLUMNS FROM datos1 WHERE Field = 'cargo'");
if ($result && $row = $result->fetch_assoc()) {
    echo "Collation: " . $row['Collation'] . "<br>";
    echo "Tipo: " . $row['Type'] . "<br>";
    echo "Null: " . $row['Null'] . "<br>";
}
?>

<hr>
<h3>📋 INSTRUCCIONES PARA DIAGNOSTICAR:</h3>
<ol>
    <li><strong>Paso 1:</strong> Revisa la tabla "5. Últimos 10 registros" - ¿Hay algún administrador?</li>
    <li><strong>Paso 2:</strong> Revisa "6. Valores únicos de 'cargo'" - ¿Aparece "Administrador(a)"?</li>
    <li><strong>Paso 3:</strong> Haz clic en <strong>"🚀 EJECUTAR PRUEBA DE INSERCIÓN"</strong></li>
    <li><strong>Paso 4:</strong> Si la prueba falla, copia el ERROR COMPLETO que aparece</li>
    <li><strong>Paso 5:</strong> Si la prueba funciona, el problema está en tu formulario</li>
</ol>

<h3>🔧 SOLUCIONES RÁPIDAS:</h3>
<ul>
    <li><strong>Si la prueba funciona:</strong> El problema está en tu <code>index_registro.php</code></li>
    <li><strong>Si la prueba falla:</strong> Comparte el mensaje de error exacto</li>
    <li><strong>Alternativa:</strong> Cambia todo el sistema a usar solo <code>"Administrador"</code> sin paréntesis</li>
</ul>

<p><a href="index_registro.php">← Volver al formulario de registro</a></p>