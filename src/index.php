<?php
$mysqli = @new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'));
echo "<h1>Reto 2 - DAW</h1>";
if ($mysqli->connect_errno) {
    echo "<p style='color:red'>Error de conexión: " . $mysqli->connect_error . "</p>";
} else {
    echo "<p style='color:green'>Conexión PHP-MySQL correcta</p>";
}
