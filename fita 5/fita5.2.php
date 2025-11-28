<?php
// Configuració de la connexió a la base de dades
$host = 'localhost';
$db   = 'world';
$user = 'admin'; // Canvia pel teu usuari de BD
$pass = 'admin123'; // Canvia per la teva contrasenya de BD
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$nom_pais_cerca = '';
$resultats = [];
$error = null;
$cerca_executada = false;

try {
    // 1. Connexió a la base de dades amb PDO
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Si s'ha enviat el formulari, agafem el valor i marquem que s'ha fet una cerca.
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['nom_pais'])) {
        $nom_pais_cerca = trim($_POST['nom_pais']);
        $cerca_executada = true;
    }

    // 3. Consulta SQL amb JOIN: country + countrylanguage
    $sql_base = "
        SELECT 
            country.Name AS nom_pais,                 /* Nom del país */
            countrylanguage.Language AS llengua,      /* Nom de la llengua */
            countrylanguage.IsOfficial AS oficial,    /* Si és oficial ('T' o 'F') */
            countrylanguage.Percentage AS percentatge /* Percentatge d'ús */
        FROM 
            country 
        INNER JOIN 
            countrylanguage ON country.Code = countrylanguage.CountryCode 
    ";
    
    $params = [];
    $sql_where = "";
    
    // Afegim la clàusula WHERE només si el camp de cerca NO està buit, per filtrar pel nom del país (coincidència parcial)
    if (!empty($nom_pais_cerca)) {
        $sql_where = " WHERE country.Name LIKE :nom_pais_cerca ";
        $params['nom_pais_cerca'] = '%' . $nom_pais_cerca . '%'; 
    }
    
    // 4. Construïm la consulta final i l'executem
    // LIMIT 500 per controlar la càrrega si no hi ha filtre
    $sql_final = $sql_base . $sql_where . " ORDER BY country.Name, countrylanguage.Percentage DESC LIMIT 500"; 

    $stmt = $pdo->prepare($sql_final);
    $stmt->execute($params);

    $resultats = $stmt->fetchAll();

} catch (\PDOException $e) {
    $error = "Error de connexió: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ca">
 <head>
    <meta charset="UTF-8">
    <title>Exercici 5.2 - Llengües per País (PDO)</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table {
            border-collapse: collapse;
            width: 70%;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid black;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .error { color: red; font-weight: bold; }
        .avís { color: orange; font-weight: bold; }
        form { margin-bottom: 20px; }
    </style>
 </head>
 
 <body>
    <h1>Llengües per País (Cerca Parcial)</h1>
 
    <form method="POST">
        <label for="nom_pais">Cerca per Nom del País (parcial):</label>
        <input type="text" id="nom_pais" name="nom_pais" value="<?php echo htmlspecialchars($nom_pais_cerca); ?>">
        <button type="submit">Cercar Llengües</button>
        <a href="?"><button type="button">Mostrar Tots els Països</button></a>
    </form>

    ---
 
    <?php
    if ($error) {
        echo "<p class='error'>❌ **ERROR CRÍTIC DE BD:** $error</p>";
    }
    
    elseif (!$error) {
        $total_resultats = count($resultats);
        
        // Missatge d'error de cerca
        if ($cerca_executada && $total_resultats === 0) {
            echo "<p class='avís'>⚠️ **ERROR DE CERCA:** No s'ha trobat cap país que coincideixi amb '<strong>" . htmlspecialchars($nom_pais_cerca) . "</strong>'.</p>";
            
        } elseif ($total_resultats > 0) {
            
            // Títol dinàmic
            if (empty($nom_pais_cerca)) {
                echo "<h2>📋 Llistat de Llengües per País (Mostrant les primeres $total_resultats)</h2>";
            } else {
                 echo "<h2>🔍 Llengües trobades per a: **" . htmlspecialchars($nom_pais_cerca) . "** ($total_resultats registres)</h2>";
            }
            
            // Taula de resultats
            echo "<table>";
            echo "<thead>";
            echo "<tr><th>País</th><th>Llengua</th><th>Oficial?</th><th>Percentatge (%)</th></tr>";
            echo "</thead>";
            echo "<tbody>";

            // Cos de la taula
            foreach ($resultats as $registre) {
                // Format de la columna 'Oficial' per fer-la més llegible
                $es_oficial = ($registre['oficial'] == 'T') ? '✅ Sí' : '❌ No';
                
                echo "<tr>";
                echo "<td>" . htmlspecialchars($registre["nom_pais"]) . "</td>";
                echo "<td>" . htmlspecialchars($registre["llengua"]) . "</td>";
                echo "<td>" . $es_oficial . "</td>";
                echo "<td>" . htmlspecialchars($registre["percentatge"]) . "</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";

        } else {
             echo "<p class='error'>La base de dades no conté dades de llengües.</p>";
        }
    }
    ?>
 </body>
</html>