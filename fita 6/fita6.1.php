<?php
// Configuració de la connexió a la base de dades
$host = 'localhost';
$db   = 'world';
$user = 'admin'; // <--- Canvia pel teu usuari de BD
$pass = 'admin123'; // <--- Canvia per la teva contrasenya de BD
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$error = null;
$missatge_succes = null;
$països = [];

try {
    // 1. Connexió a la base de dades amb PDO
    $pdo = new PDO($dsn, $user, $pass, $options);

    // --- Part 1: Obtenir la llista de països per al SELECT (Sempre necessari) ---
    $sql_països = "SELECT Code, Name FROM country ORDER BY Name";
    $stmt_països = $pdo->query($sql_països);
    $països = $stmt_països->fetchAll();


    // --- Part 2: Processament del formulari (INSERT) ---
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        // 2.1. Validació i neteja de dades
        $codi_pais   = $_POST['codi_pais'] ?? null;
        $llengua     = trim($_POST['llengua'] ?? '');
        // Utilitzem filter_var per validar i netejar el float
        $percentatge = filter_var($_POST['percentatge'] ?? 0, FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0.01, 'max_range' => 100]]);
        $oficial     = ($_POST['oficial'] == 'T') ? 'T' : 'F'; // 'T' o 'F'

        if (empty($codi_pais) || empty($llengua) || $percentatge === false) {
            $error = "Tots els camps són obligatoris i el percentatge ha de ser un valor numèric vàlid (entre 0.01 i 100).";
        } else {
            
            // 2.2. Sentència SQL d'INSERT (Sentència Preparada)
            $sql_insert = "
                INSERT INTO countrylanguage (CountryCode, Language, IsOfficial, Percentage) 
                VALUES (:codi_pais, :llengua, :oficial, :percentatge)
            ";

            // 2.3. Preparar i executar la consulta
            $stmt_insert = $pdo->prepare($sql_insert);
            
            $stmt_insert->execute([
                'codi_pais'   => $codi_pais,
                'llengua'     => $llengua,
                'oficial'     => $oficial,
                'percentatge' => $percentatge
            ]);
            
            // 2.4. Confirmació
            $missatge_succes = "✅ La llengua '**" . htmlspecialchars($llengua) . "**' s'ha afegit correctament al país (Codi: " . htmlspecialchars($codi_pais) . ").";
        }
    }

} catch (\PDOException $e) {
    // 3. Gestió d'errors (p. ex., clau primària duplicada si la llengua ja existeix per al país)
    $error = "❌ Error en l'operació de la BD: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ca">
 <head>
    <meta charset="UTF-8">
    <title>Exercici 6.1 - Afegir Llengua (PDO)</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .form-container { width: 500px; margin: 20px auto; padding: 20px; border: 1px solid #ccc; border-radius: 5px; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .radio-group label { display: inline-block; margin-right: 15px; font-weight: normal; }
        .missatge-succes { color: green; font-weight: bold; border: 1px solid green; padding: 10px; background-color: #e6ffe6; }
        .error { color: red; font-weight: bold; border: 1px solid red; padding: 10px; background-color: #ffe6e6; }
        button { background-color: #4CAF50; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; margin-top: 20px; }
    </style>
 </head>
 
 <body>
    <div class="form-container">
        <h1>➕ Exercici 6.1: Afegir Nova Llengua</h1>
        
        <?php 
        if ($error) { 
            echo "<p class='error'>$error</p>"; 
        } 
        if ($missatge_succes) { 
            echo "<p class='missatge-succes'>$missatge_succes</p>"; 
        } 
        ?>

        <form method="POST">
            
            <label for="codi_pais">País:</label>
            <select id="codi_pais" name="codi_pais" required>
                <option value="">-- Selecciona un País --</option>
                <?php
                // Omplim el SELECT amb les dades de la BD
                foreach ($països as $pais) {
                    // El valor per a la BD és el Code (p. ex., 'ESP', 'USA')
                    echo "<option value=\"" . htmlspecialchars($pais['Code']) . "\">" . htmlspecialchars($pais['Name']) . "</option>";
                }
                ?>
            </select>
            
            <label for="llengua">Llengua:</label>
            <input type="text" id="llengua" name="llengua" required maxlength="30">
            
            <label for="percentatge">Percentatge d'Usuaris (0.01 - 100):</label>
            <input type="number" id="percentatge" name="percentatge" required min="0.01" max="100" step="0.01">
            
            <label>És Llengua Oficial? (ENUM T/F):</label>
            <div class="radio-group">
                <label>
                    <input type="radio" name="oficial" value="T" required> Sí (T)
                </label>
                <label>
                    <input type="radio" name="oficial" value="F" checked required> No (F)
                </label>
            </div>

            <button type="submit">Afegir Registre</button>
        </form>
    </div>
 </body>
</html>