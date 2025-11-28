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

    // 3. Consulta SQL amb JOIN i TOTES les Columnes
    $sql_base = "
        SELECT 
            city.ID AS city_ID,
            city.Name AS nom_ciutat, 
            city.CountryCode,
            city.District,
            city.Population AS poblacio_ciutat,
            
            country.Name AS nom_pais,
            country.Continent,
            country.Population AS poblacio_pais
        FROM 
            city 
        INNER JOIN 
            country ON city.CountryCode = country.Code 
    ";
    
    $params = [];
    $sql_where = "";
    
    // Filtre de cerca pel nom del país
    if (!empty($nom_pais_cerca)) {
        $sql_where = " WHERE country.Name LIKE :nom_pais_cerca ";
        $params['nom_pais_cerca'] = '%' . $nom_pais_cerca . '%'; 
    }
    
    // 4. Construïm la consulta final i l'executem (LIMIT 500 per rendiment)
    $sql_final = $sql_base . $sql_where . " ORDER BY country.Name, city.Name LIMIT 500"; 

    $stmt = $pdo->prepare($sql_final);
    $stmt->execute($params);

    $resultats = $stmt->fetchAll();

} catch (\PDOException $e) {
    // Captura d'errors de connexió
    $error = "Error de connexió: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="ca">
 <head>
    <meta charset="UTF-8">
    <title>Exercici 5.1 - Totes les Columnes (PDO)</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table {
            border-collapse: collapse;
            width: 100%; /* Augmentem l'amplada per a més columnes */
            margin-top: 20px;
            font-size: 0.8em; /* Reduïm la lletra per encaixar */
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            white-space: nowrap;
        }
        .error { color: red; font-weight: bold; }
        .avís { color: orange; font-weight: bold; }
        form { margin-bottom: 20px; }
    </style>
 </head>
 
 <body>
    <h1>Cerca de Ciutats i Països (Totes les Columnes)</h1>
 
    <form method="POST">
        <label for="nom_pais">Nom del País (parcial):</label>
        <input type="text" id="nom_pais" name="nom_pais" value="<?php echo htmlspecialchars($nom_pais_cerca); ?>">
        <button type="submit">Cercar</button>
        <a href="?"><button type="button">Mostrar Tots els Països</button></a>
    </form>
    <?php
    if ($error) {
        echo "<p class='error'>❌ **ERROR CRÍTIC DE BD:** $error</p>";
    }
    
    elseif (!$error) {
        $total_resultats = count($resultats);
        
        if ($cerca_executada && $total_resultats === 0) {
            echo "<p class='avís'>⚠️ **ERROR DE CERCA:** No s'ha trobat cap país que coincideixi amb '<strong>" . htmlspecialchars($nom_pais_cerca) . "</strong>'.</p>";
            
        } elseif ($total_resultats > 0) {
            
            // Títol dinàmic
            if (empty($nom_pais_cerca)) {
                echo "<h2>📋 Totes les Ciutats i els Països (Mostrant les primeres $total_resultats)</h2>";
            } else {
                 echo "<h2>🔍 Resultats de la cerca per a: **" . htmlspecialchars($nom_pais_cerca) . "** ($total_resultats ciutat/s trobades)</h2>";
            }
            
            // Taula de resultats
            echo "<table>";
            echo "<thead>";
            echo "<tr>";
            
            // Capçalera de la taula (usant les claus de la primera fila)
            // Això fa que la capçalera sigui dinàmica segons els camps seleccionats.
            $columnes = array_keys($resultats[0]);
            foreach ($columnes as $col) {
                echo "<th>" . htmlspecialchars($col) . "</th>";
            }
            
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";

            // Cos de la taula
            foreach ($resultats as $registre) {
                echo "<tr>";
                foreach ($registre as $valor) {
                    echo "<td>" . htmlspecialchars($valor) . "</td>";
                }
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";

        } else {
             echo "<p class='error'>La base de dades no conté cap ciutat ni país. Assegura't d'haver importat `world.sql`.</p>";
        }
    }
    ?>
 </body>
</html>