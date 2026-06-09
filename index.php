<?php
require_once 'db.php';

// Διαβάζουμε τα φίλτρα από το URL. Με αυτόν τον τρόπο η αναζήτηση και τα dropdowns
// μπορούν να λειτουργούν μαζί και να διατηρούνται μετά από κάθε ανανέωση της σελίδας.
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$type_filter = isset($_GET['type']) ? trim($_GET['type']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

// Υπολογισμός των βασικών στατιστικών που εμφανίζονται στις τέσσερις κάρτες
// του dashboard. Οι άδειες εδώ αφορούν τους χειριστές και υπολογίζονται από
// το πεδίο license_expiry_date του πίνακα operators.
try {
    // Συνολικός αριθμός μηχανημάτων που είναι καταχωρημένα στο σύστημα.
    $stmt = $pdo->query("SELECT COUNT(*) FROM machines");
    $total_machines = $stmt->fetchColumn();

    // Ενεργές άδειες χειριστών: θεωρούνται όσες λήγουν μετά από περισσότερες από 30 ημέρες.
    $stmt = $pdo->query("SELECT COUNT(*) FROM operators WHERE license_expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $active_permits = $stmt->fetchColumn();

    // Προειδοποίηση: άδειες χειριστών που λήγουν μέσα στις επόμενες 30 ημέρες.
    $stmt = $pdo->query("SELECT COUNT(*) FROM operators WHERE license_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
    $warning_permits = $stmt->fetchColumn();

    // Ληγμένες άδειες χειριστών: η ημερομηνία λήξης τους είναι μικρότερη από τη σημερινή.
    $stmt = $pdo->query("SELECT COUNT(*) FROM operators WHERE license_expiry_date < CURDATE()");
    $expired_permits = $stmt->fetchColumn();
} catch (\PDOException $e) {
    die("Σφάλμα κατά την ανάκτηση στατιστικών: " . $e->getMessage());
}

// Φέρνουμε όλους τους διαφορετικούς τύπους μηχανημάτων ώστε το dropdown φίλτρου
// να ενημερώνεται αυτόματα από τα δεδομένα της βάσης.
try {
    $types_stmt = $pdo->query("SELECT DISTINCT type FROM machines ORDER BY type");
    $machine_types = $types_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (\PDOException $e) {
    $machine_types = [];
}

// Βασικό query για τον πίνακα του dashboard. Χρησιμοποιούμε LEFT JOIN ώστε να
// εμφανίζονται και μηχανήματα που δεν έχουν ακόμα άδεια ή ανατεθειμένο χειριστή.
$sql = "SELECT m.*, p.permit_number, p.expiry_date AS permit_expiry_date, p.inspector_name,
        CONCAT(o.first_name, ' ', o.last_name) AS operator_name,
        o.license_number AS operator_license_number,
        o.license_expiry_date AS operator_license_expiry_date
        FROM machines m
        LEFT JOIN permits p ON m.id = p.machine_id
        LEFT JOIN operator_assignments oa ON m.id = oa.machine_id
        LEFT JOIN operators o ON oa.operator_id = o.id
        WHERE 1=1";

$params = [];

// Αν υπάρχει κείμενο αναζήτησης, ψάχνουμε και στο όνομα του μηχανήματος και στον σειριακό αριθμό.
// Χρησιμοποιούνται δύο διαφορετικές παράμετροι επειδή το PDO δεν δέχεται πάντα το ίδιο placeholder δύο φορές.
if (!empty($search)) {
    $sql .= " AND (m.name LIKE :search_name OR m.serial_number LIKE :search_serial OR o.first_name LIKE :search_first_name OR o.last_name LIKE :search_last_name OR o.license_number LIKE :search_license)";
    $params['search_name'] = '%' . $search . '%';
    $params['search_serial'] = '%' . $search . '%';
    $params['search_first_name'] = '%' . $search . '%';
    $params['search_last_name'] = '%' . $search . '%';
    $params['search_license'] = '%' . $search . '%';
}

// Φίλτρο τύπου μηχανήματος, π.χ. CNC, Ρομποτική, Λέβητας.
if (!empty($type_filter)) {
    $sql .= " AND m.type = :type";
    $params['type'] = $type_filter;
}

// Φίλτρο κατάστασης άδειας. Δεν βασιζόμαστε μόνο στο αποθηκευμένο status,
// αλλά υπολογίζουμε την κατάσταση από την πραγματική ημερομηνία λήξης.
if (!empty($status_filter)) {
    if ($status_filter === 'active') {
        $sql .= " AND o.license_expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($status_filter === 'warning') {
        $sql .= " AND o.license_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($status_filter === 'expired') {
        $sql .= " AND o.license_expiry_date < CURDATE()";
    }
}

$sql .= " ORDER BY m.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $machines = $stmt->fetchAll();
} catch (\PDOException $e) {
    die("Σφάλμα κατά την ανάκτηση μηχανημάτων: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Σύστημα Διαχείρισης Αδειών Μηχανημάτων</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <header>
        <div class="nav-container">
            <a href="index.php" class="logo">
                IDPES
            </a>
            <nav>
                <ul>
                    <li><a href="index.php" class="active">Αρχική</a></li>
                    <li><a href="add_machine.php">Νέο Μηχάνημα</a></li>
                    <li><a href="add_permit.php">Άδειες & Χειριστές</a></li>
                    <li><a href="operators.php">Ανάθεση Χειριστή</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>

        <div class="page-header">
            <h1>Διαχείριση Αδειών Λειτουργίας</h1>
            <p>Παρακολούθηση πιστοποιήσεων, αδειών και αναθέσεων προσωπικού σε μηχανήματα παραγωγής.</p>
        </div>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Μηχανήματα</h3>
                    <div class="stat-number"><?php echo htmlspecialchars($total_machines); ?></div>
                </div>
                <div class="stat-icon total">🏭</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Ενεργές Άδειες Χειριστών</h3>
                    <div class="stat-number"><?php echo htmlspecialchars($active_permits); ?></div>
                </div>
                <div class="stat-icon active">✅</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Λήγουν Σύντομα</h3>
                    <div class="stat-number"><?php echo htmlspecialchars($warning_permits); ?></div>
                </div>
                <div class="stat-icon warning">⚠️</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Ληγμένες Άδειες Χειριστών</h3>
                    <div class="stat-number"><?php echo htmlspecialchars($expired_permits); ?></div>
                </div>
                <div class="stat-icon danger">🚨</div>
            </div>
        </section>

        <section class="controls-bar">
            <form action="index.php" method="GET" class="search-box" id="machine-search-form">
                <input type="text" name="q" id="machine-search-input" placeholder="Αναζήτηση με μηχάνημα, σειριακό, χειριστή ή άδεια..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                <?php if (!empty($type_filter)): ?>
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type_filter); ?>">
                <?php endif; ?>
                <?php if (!empty($status_filter)): ?>
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                <?php endif; ?>
            </form>

            <div class="filter-group">
                <select onchange="location = this.value;">
                    <option value="index.php?q=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">Όλοι οι Τύποι</option>
                    <?php foreach ($machine_types as $type): ?>
                        <option value="index.php?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type); ?>&status=<?php echo urlencode($status_filter); ?>" <?php echo $type_filter === $type ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select onchange="location = this.value;">
                    <option value="index.php?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>">Όλες οι Άδειες Χειριστών</option>
                    <option value="index.php?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>&status=active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Ενεργές</option>
                    <option value="index.php?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>&status=warning" <?php echo $status_filter === 'warning' ? 'selected' : ''; ?>>Λήγουν Σύντομα</option>
                    <option value="index.php?q=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>&status=expired" <?php echo $status_filter === 'expired' ? 'selected' : ''; ?>>Ληγμένες</option>
                </select>

                <?php if (!empty($search) || !empty($type_filter) || !empty($status_filter)): ?>
                    <a href="index.php" class="btn btn-secondary" style="padding: 0.75rem 1.2rem;">Καθαρισμός</a>
                <?php endif; ?>
            </div>
        </section>

        <section class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Μηχάνημα</th>
                        <th>Σειριακός Αριθμός</th>
                        <th>Τύπος</th>
                        <th>Τοποθεσία</th>
                        <th>Χειριστής</th>
                        <th>Αρ. Άδειας Χειριστή</th>
                        <th>Λήξη Άδειας Χειριστή</th>
                        <th>Κατάσταση</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($machines) > 0): ?>
                        <?php foreach ($machines as $machine): 
                            // Για κάθε γραμμή του πίνακα υπολογίζουμε το χρώμα και το κείμενο του badge.
                            // Έτσι η ένδειξη μένει σωστή ακόμα κι αν αλλάξει η σημερινή ημερομηνία.
                            $expiry = $machine['operator_license_expiry_date'];
                            $today = date('Y-m-d');
                            $warning_date = date('Y-m-d', strtotime('+30 days'));

                            if (!$expiry) {
                                $badge_class = 'danger';
                                $badge_text = 'Χωρίς Χειριστή';
                            } elseif ($expiry < $today) {
                                $badge_class = 'danger';
                                $badge_text = 'Ληγμένη';
                            } elseif ($expiry <= $warning_date) {
                                $badge_class = 'warning';
                                $badge_text = 'Λήγει Σύντομα';
                            } else {
                                $badge_class = 'active';
                                $badge_text = 'Ενεργή';
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($machine['name']); ?></strong></td>
                                <td><code><?php echo htmlspecialchars($machine['serial_number']); ?></code></td>
                                <td><span class="badge info"><?php echo htmlspecialchars($machine['type']); ?></span></td>
                                <td><strong><?php echo htmlspecialchars($machine['location']); ?></strong></td>
                                <td>
                                    <?php if ($machine['operator_name']): ?>
                                        👤 <?php echo htmlspecialchars($machine['operator_name']); ?>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary); font-style: italic;">Μη ανατεθειμένο</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($machine['operator_license_number'] ?? '-'); ?></td>
                                <td><?php echo $expiry ? date('d/m/Y', strtotime($expiry)) : '-'; ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $badge_text; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                                Δεν βρέθηκαν μηχανήματα που να ικανοποιούν τα κριτήρια αναζήτησης.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> IDPES - Σύστημα Διαχείρισης Αδειών Μηχανημάτων.</p>
    </footer>

    <script>
        const searchForm = document.getElementById('machine-search-form');
        const searchInput = document.getElementById('machine-search-input');
        let searchTimer;

        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                searchForm.submit();
            }, 500);
        });
    </script>

</body>
</html>
