<?php
// Φορτώνουμε τη σύνδεση με τη βάση δεδομένων. Η σελίδα αυτή χρειάζεται πρόσβαση
// στους χειριστές, στα μηχανήματα και στις αναθέσεις μεταξύ τους.
require_once 'db.php';

$error_operator = '';
$success_operator = '';
$error_assignment = '';
$success_assignment = '';

// Φόρμα καταχώρησης νέου χειριστή. Εκτελείται μόνο όταν το action είναι add_operator,
// ώστε να μην μπερδεύεται με τη δεύτερη φόρμα της ανάθεσης.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_operator') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $license_number = trim($_POST['license_number']);
    $license_type = trim($_POST['license_type']);
    $license_expiry_date = trim($_POST['license_expiry_date']);

    if (empty($first_name) || empty($last_name) || empty($license_number) || empty($license_type) || empty($license_expiry_date)) {
        $error_operator = 'Παρακαλώ συμπληρώστε όλα τα πεδία του χειριστή.';
    } else {
        try {
            // Ο αριθμός άδειας είναι μοναδικός για κάθε χειριστή και δεν πρέπει να επαναλαμβάνεται.
            $check_license = $pdo->prepare("SELECT COUNT(*) FROM operators WHERE license_number = ?");
            $check_license->execute([$license_number]);
            if ($check_license->fetchColumn() > 0) {
                throw new Exception("Ο Αριθμός Άδειας '$license_number' χρησιμοποιείται ήδη.");
            }

            // Η κατάσταση του χειριστή προκύπτει από την ημερομηνία λήξης της άδειάς του.
            // Αν η άδεια έχει λήξει, ο χειριστής εμφανίζεται ως Expired.
            $today = date('Y-m-d');
            $operator_status = ($license_expiry_date < $today) ? 'Expired' : 'Active';

            // Εισαγωγή του χειριστή στον πίνακα operators.
            $stmt = $pdo->prepare("INSERT INTO operators (first_name, last_name, license_number, license_type, license_expiry_date, status) VALUES (:first_name, :last_name, :license_number, :license_type, :license_expiry_date, :status)");
            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'license_number' => $license_number,
                'license_type' => $license_type,
                'license_expiry_date' => $license_expiry_date,
                'status' => $operator_status
            ]);

            $success_operator = "Ο χειριστής καταχωρήθηκε με επιτυχία!";
            
            // Μετά την επιτυχία αδειάζουμε τη φόρμα για να μη μείνουν οι παλιές τιμές στα πεδία.
            $_POST = array();
        } catch (Exception $e) {
            $error_operator = $e->getMessage();
        }
    }
}

// Φόρμα ανάθεσης χειριστή σε μηχάνημα. Εδώ συνδέεται ένα machine_id με ένα operator_id
// στον ενδιάμεσο πίνακα operator_assignments.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_operator') {
    $machine_id = isset($_POST['machine_id']) ? intval($_POST['machine_id']) : 0;
    $operator_id = isset($_POST['operator_id']) ? intval($_POST['operator_id']) : 0;

    if ($machine_id <= 0 || $operator_id <= 0) {
        $error_assignment = 'Παρακαλώ επιλέξτε μηχάνημα και χειριστή.';
    } else {
        try {
            // Αν υπάρχει ήδη ακριβώς η ίδια ανάθεση, δεν χρειάζεται να δημιουργηθεί δεύτερη ίδια γραμμή.
            $check_assignment = $pdo->prepare("SELECT COUNT(*) FROM operator_assignments WHERE machine_id = ? AND operator_id = ?");
            $check_assignment->execute([$machine_id, $operator_id]);
            if ($check_assignment->fetchColumn() > 0) {
                throw new Exception("Η συγκεκριμένη ανάθεση χειριστή στο μηχάνημα υπάρχει ήδη.");
            }

            // Η εργασία θεωρεί ότι κάθε μηχάνημα έχει έναν ενεργό υπεύθυνο χειριστή.
            // Για αυτό διαγράφουμε τυχόν προηγούμενη ανάθεση του ίδιου μηχανήματος πριν βάλουμε τη νέα.
            $delete_old = $pdo->prepare("DELETE FROM operator_assignments WHERE machine_id = ?");
            $delete_old->execute([$machine_id]);

            // Δημιουργία της νέας σχέσης μηχανήματος-χειριστή.
            $stmt = $pdo->prepare("INSERT INTO operator_assignments (machine_id, operator_id) VALUES (?, ?)");
            $stmt->execute([$machine_id, $operator_id]);

            $success_assignment = "Η ανάθεση ολοκληρώθηκε με επιτυχία!";
            $_POST = array();
        } catch (Exception $e) {
            $error_assignment = $e->getMessage();
        }
    }
}

// Φέρνουμε τα δεδομένα που χρειάζεται η σελίδα για τους πίνακες και τα dropdowns.
try {
    // Όλοι οι χειριστές, ταξινομημένοι αλφαβητικά.
    $stmt_operators = $pdo->query("SELECT * FROM operators ORDER BY last_name, first_name");
    $operators = $stmt_operators->fetchAll();

    // Όλα τα μηχανήματα, ώστε να μπορεί να επιλεγεί κάποιο για ανάθεση.
    $stmt_machines = $pdo->query("SELECT id, name, serial_number FROM machines ORDER BY name");
    $machines = $stmt_machines->fetchAll();
} catch (\PDOException $e) {
    die("Σφάλμα κατά την ανάκτηση δεδομένων: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Διαχείριση Χειριστών & Αναθέσεων</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <!-- Κεφαλίδα & Πλοήγηση -->
    <header>
        <div class="nav-container">
            <a href="index.php" class="logo">
                IDPES
            </a>
            <nav>
                <ul>
                    <li><a href="index.php">Αρχική (Dashboard)</a></li>
                    <li><a href="add_machine.php">Νέο Μηχάνημα</a></li>
                    <li><a href="operators.php" class="active">Χειριστές</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Κύριο Περιεχόμενο -->
    <main>
        
        <!-- Τίτλος Σελίδας -->
        <div class="page-header">
            <h1>Διαχείριση Χειριστών & Αναθέσεις</h1>
            <p>Εγγραφή νέων χειριστών, παρακολούθηση των επαγγελματικών τους αδειών και ανάθεση υπευθύνων ανά μηχάνημα.</p>
        </div>

        <!-- Διάταξη Δύο Στηλών για Φόρμες -->
        <div class="form-layout" style="margin-bottom: 2rem;">
            
            <!-- Στήλη 1: Φόρμα Νέου Χειριστή -->
            <div class="form-card">
                <div class="form-title">🆕 Εγγραφή Νέου Χειριστή</div>
                
                <?php if (!empty($error_operator)): ?>
                    <div class="alert-msg alert-danger">
                        ❌ <?php echo htmlspecialchars($error_operator); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success_operator)): ?>
                    <div class="alert-msg alert-success">
                        ✅ <?php echo htmlspecialchars($success_operator); ?>
                    </div>
                <?php endif; ?>

                <form action="operators.php" method="POST">
                    <input type="hidden" name="action" value="add_operator">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="first_name">Όνομα *</label>
                            <input type="text" id="first_name" name="first_name" required placeholder="π.χ. Ιωάννης" value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Επώνυμο *</label>
                            <input type="text" id="last_name" name="last_name" required placeholder="π.χ. Παπαδόπουλος" value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="license_number">Αριθμός Άδειας *</label>
                            <input type="text" id="license_number" name="license_number" required placeholder="π.k. LIC-CNC-001" value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="license_type">Τύπος Πιστοποίησης *</label>
                            <input type="text" id="license_type" name="license_type" required placeholder="π.χ. Χειριστής CNC" value="<?php echo htmlspecialchars($_POST['license_type'] ?? ''); ?>">
                        </div>
                        <div class="form-group full-width">
                            <label for="license_expiry_date">Ημερομηνία Λήξης Άδειας *</label>
                            <input type="date" id="license_expiry_date" name="license_expiry_date" required value="<?php echo htmlspecialchars($_POST['license_expiry_date'] ?? ''); ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn full-width" style="margin-top: 1rem;">💾 Εγγραφή Χειριστή</button>
                </form>
            </div>

            <!-- Στήλη 2: Φόρμα Ανάθεσης σε Μηχάνημα -->
            <div class="form-card">
                <div class="form-title">🔗 Ανάθεση Χειριστή σε Εξοπλισμό</div>
                
                <?php if (!empty($error_assignment)): ?>
                    <div class="alert-msg alert-danger">
                        ❌ <?php echo htmlspecialchars($error_assignment); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success_assignment)): ?>
                    <div class="alert-msg alert-success">
                        ✅ <?php echo htmlspecialchars($success_assignment); ?>
                    </div>
                <?php endif; ?>

                <form action="operators.php" method="POST">
                    <input type="hidden" name="action" value="assign_operator">
                    
                    <div class="form-group">
                        <label for="machine_id">Επιλογή Μηχανήματος *</label>
                        <select id="machine_id" name="machine_id" required>
                            <option value="">Επιλέξτε Μηχάνημα...</option>
                            <?php foreach ($machines as $machine): ?>
                                <option value="<?php echo $machine['id']; ?>" <?php echo (($_POST['machine_id'] ?? 0) == $machine['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($machine['name']); ?> (<?php echo htmlspecialchars($machine['serial_number']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="operator_id">Επιλογή Χειριστή *</label>
                        <select id="operator_id" name="operator_id" required>
                            <option value="">Επιλέξτε Χειριστή...</option>
                            <?php foreach ($operators as $op): ?>
                                <option value="<?php echo $op['id']; ?>" <?php echo (($_POST['operator_id'] ?? 0) == $op['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($op['last_name'] . ' ' . $op['first_name']); ?> - <?php echo htmlspecialchars($op['license_type']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn full-width" style="margin-top: 2rem;">🔗 Ορισμός Ανάθεσης</button>
                </form>
            </div>

        </div>

        <!-- Πίνακας Χειριστών -->
        <div class="page-header" style="margin-top: 3rem;">
            <h2>Λίστα Εγγεγραμμένων Χειριστών</h2>
        </div>

        <section class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Ονοματεπώνυμο</th>
                        <th>Αριθμός Άδειας</th>
                        <th>Επαγγελματική Άδεια</th>
                        <th>Ημερομηνία Λήξης</th>
                        <th>Κατάσταση</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($operators) > 0): ?>
                        <?php foreach ($operators as $op): 
                            $expiry = $op['license_expiry_date'];
                            $today = date('Y-m-d');
                            $op_status = $op['status'];
                            
                            // Υπολογισμός κατάστασης κατά την εμφάνιση, ώστε οι ληγμένες άδειες
                            // να φαίνονται σωστά χωρίς να χρειάζεται χειροκίνητη ενημέρωση στη βάση.
                            if ($expiry < $today) {
                                $badge_class = 'danger';
                                $badge_text = 'Ληγμένη';
                            } else {
                                $badge_class = ($op_status === 'Active') ? 'active' : 'danger';
                                $badge_text = ($op_status === 'Active') ? 'Ενεργή' : 'Σε Αναστολή';
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($op['last_name'] . ' ' . $op['first_name']); ?></strong></td>
                                <td><code><?php echo htmlspecialchars($op['license_number']); ?></code></td>
                                <td><?php echo htmlspecialchars($op['license_type']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($expiry)); ?></td>
                                <td>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $badge_text; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-secondary); padding: 2rem;">
                                Δεν υπάρχουν καταχωρημένοι χειριστές στη βάση δεδομένων.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

    </main>

    <!-- Υποσέλιδο -->
    <footer>
        <p>&copy; <?php echo date('Y'); ?> IDPES - Σύστημα Διαχείρισης Αδειών Μηχανημάτων.</p>
    </footer>

</body>
</html>
