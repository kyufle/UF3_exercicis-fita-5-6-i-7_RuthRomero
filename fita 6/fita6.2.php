<?php
// Configuració de la connexió
$host = 'localhost';
$db   = 'world'; // Assegura't que és la BD que conté les taules usuaris i tipus_usuari
$user = 'admin'; 
$pass = 'admin123'; 
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$error = null;
$missatge_succes = null;
$tipus_usuaris = [];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // --- Part 1: Obtenir els Tipus d'Usuari per al SELECT ---
    $sql_tipus = "SELECT id, nom FROM tipus_usuari ORDER BY nom";
    $stmt_tipus = $pdo->query($sql_tipus);
    $tipus_usuaris = $stmt_tipus->fetchAll();


    // --- Part 2: Processament del formulari (INSERT d'Usuari) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        // 2.1. Validació i neteja de dades
        $nom_usuari = trim($_POST['nom_usuari'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        // El tipus d'usuari és l'ID de la taula tipus_usuari
        $id_tipus   = filter_var($_POST['id_tipus'] ?? 0, FILTER_VALIDATE_INT); 

        if (empty($nom_usuari) || empty($email) || $id_tipus === false || $id_tipus < 1) {
            $error = "Tots els camps són obligatoris. Assegura't de seleccionar un tipus d'usuari.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "El format de l'adreça de correu electrònic no és vàlid.";
        } else {
            
            // 2.2. Sentència SQL d'INSERT
            $sql_insert = "
                INSERT INTO usuaris (nom_usuari, email, id_tipus) 
                VALUES (:nom_usuari, :email, :id_tipus)
            ";

            // 2.3. Preparar i executar la consulta
            $stmt_insert = $pdo->prepare($sql_insert);
            
            $stmt_insert->execute([
                'nom_usuari' => $nom_usuari,
                'email'      => $email,
                'id_tipus'   => $id_tipus
            ]);
            
            // 2.4. Confirmació
            $missatge_succes = "✅ L'usuari '**" . htmlspecialchars($nom_usuari) . "**' s'ha registrat correctament.";
        }
    }

} catch (\PDOException $e) {
    // Gestió d'errors (p. ex., nom d'usuari duplicat o FK incorrecta)
    $error = "❌ Error en l'operació de la BD: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ca">
 <head>
    <meta charset="UTF-8">
    <title>Exercici 6.2 - Registre d'Usuaris (PDO)</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .form-container { width: 500px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="text"], select { width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .missatge-succes { color: green; font-weight: bold; border: 1px solid green; padding: 10px; background-color: #e6ffe6; }
        .error { color: red; font-weight: bold; border: 1px solid red; padding: 10px; background-color: #ffe6e6; }
        button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; margin-top: 20px; }
    </style>
 </head>
 
 <body>
    <div class="form-container">
        <h1>👤 Exercici 6.2: Formulari de Registre</h1>
        
        <?php 
        if ($error) { 
            echo "<p class='error'>$error</p>"; 
        } 
        if ($missatge_succes) { 
            echo "<p class='missatge-succes'>$missatge_succes</p>"; 
        } 
        ?>

        <form method="POST">
            
            <label for="nom_usuari">Nom d'Usuari:</label>
            <input type="text" id="nom_usuari" name="nom_usuari" required maxlength="100">
            
            <label for="email">Correu Electrònic (Email):</label>
            <input type="text" id="email" name="email" required maxlength="100">
            
            <label for="id_tipus">Tipus d'Usuari:</label>
            <select id="id_tipus" name="id_tipus" required>
                <option value="">-- Selecciona el Tipus --</option>
                <?php
                // Omplim el SELECT amb l'ID i el Nom de la taula tipus_usuari
                foreach ($tipus_usuaris as $tipus) {
                    // El valor que s'envia (id_tipus) és l'ID (la clau forana)
                    echo "<option value=\"" . htmlspecialchars($tipus['id']) . "\">" . htmlspecialchars($tipus['nom']) . "</option>";
                }
                ?>
            </select>

            <button type="submit">Registrar Usuari</button>
        </form>
    </div>
 </body>
</html>