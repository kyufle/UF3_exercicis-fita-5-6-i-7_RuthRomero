<?php
// Configuració de la connexió
$host = 'localhost';
$db   = 'world'; // Pots canviar-ho a una altra BD o crear una de nova
$user = 'admin'; 
$pass = 'admin123'; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$missatge = '';

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // 1. Creació de la taula TIPUS_USUARI
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tipus_usuari (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(50) NOT NULL UNIQUE
        ) ENGINE=InnoDB;
    ");

    // 2. Creació de la taula USUARIS amb Clau Forana (FK)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuaris (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nom_usuari VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL,
            id_tipus INT UNSIGNED NOT NULL,
            
            -- Definició de la Clau Forana
            FOREIGN KEY (id_tipus) REFERENCES tipus_usuari(id)
        ) ENGINE=InnoDB;
    ");

    // 3. Inserció de dades inicials a TIPUS_USUARI
    $tipus = ['Alumne', 'Professor'];
    $stmt = $pdo->prepare("INSERT IGNORE INTO tipus_usuari (nom) VALUES (?)");
    foreach ($tipus as $t) {
        $stmt->execute([$t]);
    }

    $missatge = "✅ Base de dades i taules 'tipus_usuari' i 'usuaris' creades i inicialitzades correctament.";

} catch (\PDOException $e) {
    $missatge = "❌ ERROR: No s'ha pogut configurar la BD. " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <title>Configuració BD - Exercici 6.2</title>
</head>
<body>
    <h1>Configuració Inicial de la BD</h1>
    <p><?= $missatge ?></p>
    <p>Un cop vegis el missatge d'èxit, ja pots utilitzar el codi del formulari de registre.</p>
</body>
</html>