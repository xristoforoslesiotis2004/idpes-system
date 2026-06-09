<?php
// Φορτώνουμε το αρχείο σύνδεσης, ώστε η σελίδα να μπορεί να διαβάζει και να γράφει
// στους πίνακες machines, permits και operators της βάσης machinery_db.
require_once 'db.php';

$error_permit = '';
$success_permit = '';
$error_operator = '';
$success_operator = '';

// Οι διαθέσιμοι τύποι άδειας χειριστή εμφανίζονται σε dropdown.
// Η χρήση προκαθορισμένης λίστας βοηθά να μη γράφονται διαφορετικές εκδοχές
// της ίδιας ειδικότητας από τον χρήστη.
$allowed_license_types = [
    'Χειριστής CNC',
    'Τεχνικός Ρομποτικής',
    'Χειριστής Πρέσας',
    'Χειριστής Λέβητα',
    'Χειριστής Γερανού'
];

// Πρώτη φόρμα της σελίδας: καταχώρηση ή αντικατάσταση άδειας λειτουργίας μηχανήματος.
// Το hidden πεδίο action μας δείχνει ποια από τις δύο φόρμες υποβλήθηκε.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_permit') {
    $machine_id = isset($_POST['machine_id']) ? intval($_POST['machine_id']) : 0;
    $permit_number = trim($_POST['permit_number'] ?? '');
    $issue_date = trim($_POST['issue_date'] ?? '');
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $inspector_name = trim($_POST['inspector_name'] ?? '');

    // Βασικός έλεγχος εγκυρότητας πριν από την αποθήκευση.
    // Αν λείπει κάποιο υποχρεωτικό πεδίο, δεν γίνεται καμία αλλαγή στη βάση.
    if ($machine_id <= 0 || empty($permit_number) || empty($issue_date) || empty($expiry_date) || empty($inspector_name)) {
        $error_permit = 'Όλα τα πεδία της άδειας είναι υποχρεωτικά.';
    } elseif ($issue_date > $expiry_date) {
        $error_permit = 'Η ημερομηνία έκδοσης δεν μπορεί να είναι μεταγενέστερη της ημερομηνίας λήξης.';
    } elseif (strlen($inspector_name) < 3) {
        $error_permit = 'Το όνομα του επιθεωρητή πρέπει να έχει τουλάχιστον 3 χαρακτήρες.';
    } else {
        try {
            // Ο αριθμός άδειας πρέπει να είναι μοναδικός, ώστε να μην υπάρχουν δύο εγγραφές
            // με τον ίδιο κωδικό πιστοποίησης.
            $check_permit = $pdo->prepare("SELECT COUNT(*) FROM permits WHERE permit_number = ?");
            $check_permit->execute([$permit_number]);
            if ($check_permit->fetchColumn() > 0) {
                throw new Exception("Ο Αριθμός Αδείας '$permit_number' υπάρχει ήδη καταχωρημένος.");
            }

            // Η κατάσταση της άδειας υπολογίζεται αυτόματα από την ημερομηνία λήξης.
            // Έτσι ο χρήστης δεν χρειάζεται να επιλέγει χειροκίνητα Active, Warning ή Expired.
            $today = date('Y-m-d');
            $warning_date = date('Y-m-d', strtotime('+30 days'));
            $permit_status = 'Active';
            if ($expiry_date < $today) {
                $permit_status = 'Expired';
            } elseif ($expiry_date <= $warning_date) {
                $permit_status = 'Warning';
            }

            // Στο συγκεκριμένο σύστημα κρατάμε μία τρέχουσα άδεια ανά μηχάνημα.
            // Γι' αυτό, πριν μπει η νέα άδεια, αφαιρείται η προηγούμενη εγγραφή του ίδιου μηχανήματος.
            $delete_old = $pdo->prepare("DELETE FROM permits WHERE machine_id = ?");
            $delete_old->execute([$machine_id]);

            // Αποθήκευση της νέας άδειας λειτουργίας με την κατάσταση που υπολογίστηκε παραπάνω.
            $stmt = $pdo->prepare("INSERT INTO permits (machine_id, permit_number, issue_date, expiry_date, inspector_name, status) VALUES (:machine_id, :permit_number, :issue_date, :expiry_date, :inspector_name, :status)");
            $stmt->execute([
                'machine_id' => $machine_id,
                'permit_number' => $permit_number,
                'issue_date' => $issue_date,
                'expiry_date' => $expiry_date,
                'inspector_name' => $inspector_name,
                'status' => $permit_status
            ]);

            $success_permit = "Η άδεια λειτουργίας καταχωρήθηκε με επιτυχία!";
            $_POST = array(); // Καθαρισμός
        } catch (Exception $e) {
            $error_permit = $e->getMessage();
        }
    }
}

// Δεύτερη φόρμα της σελίδας: καταχώρηση νέου χειριστή και της επαγγελματικής του άδειας.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_operator') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $license_type = trim($_POST['license_type'] ?? '');
    $license_expiry_date = trim($_POST['license_expiry_date'] ?? '');

    // Ελέγχουμε ότι συμπληρώθηκαν όλα τα απαραίτητα στοιχεία του χειριστή.
    // Τα ονόματα πρέπει να έχουν τουλάχιστον δύο χαρακτήρες για να αποφεύγονται τυχαίες εγγραφές.
    if (empty($first_name) || empty($last_name) || empty($license_number) || empty($license_type) || empty($license_expiry_date)) {
        $error_operator = 'Όλα τα πεδία του χειριστή είναι υποχρεωτικά.';
    } elseif (strlen($first_name) < 2 || strlen($last_name) < 2) {
        $error_operator = 'Το Όνομα και το Επώνυμο πρέπει να έχουν τουλάχιστον 2 χαρακτήρες.';
    } elseif (!in_array($license_type, $allowed_license_types)) {
        $error_operator = 'Ο επιλεγμένος τύπος πιστοποίησης δεν είναι έγκυρος.';
    } else {
        try {
            // Κάθε επαγγελματική άδεια χειριστή πρέπει να εμφανίζεται μία φορά στο σύστημα.
            $check_license = $pdo->prepare("SELECT COUNT(*) FROM operators WHERE license_number = ?");
            $check_license->execute([$license_number]);
            if ($check_license->fetchColumn() > 0) {
                throw new Exception("Ο Αριθμός Επαγγελματικής Άδειας '$license_number' χρησιμοποιείται ήδη.");
            }

            // Αν η άδεια έχει περάσει την ημερομηνία λήξης της, ο χειριστής καταχωρείται ως Expired.
            // Διαφορετικά θεωρείται Active.
            $today = date('Y-m-d');
            $operator_status = ($license_expiry_date < $today) ? 'Expired' : 'Active';

            // Αποθηκεύουμε τον νέο χειριστή στον πίνακα operators.
            $stmt = $pdo->prepare("INSERT INTO operators (first_name, last_name, license_number, license_type, license_expiry_date, status) VALUES (:first_name, :last_name, :license_number, :license_type, :license_expiry_date, :status)");
            $stmt->execute([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'license_number' => $license_number,
                'license_type' => $license_type,
                'license_expiry_date' => $license_expiry_date,
                'status' => $operator_status
            ]);

            $success_operator = "Ο χειριστής εγγράφηκε με επιτυχία!";
            // Καθαρισμός των τιμών της φόρμας μετά από επιτυχημένη καταχώρηση.
            $_POST = array();
        } catch (Exception $e) {
            $error_operator = $e->getMessage();
        }
    }
}

// Ανάκτηση δεδομένων που χρειάζονται για την εμφάνιση της σελίδας.
// Τα μηχανήματα χρησιμοποιούνται στο dropdown της άδειας και οι χειριστές στον κάτω πίνακα.
try {
    // Λίστα μηχανημάτων για επιλογή κατά την έκδοση άδειας.
    $stmt_machines = $pdo->query("SELECT id, name, serial_number FROM machines ORDER BY name");
    $machines = $stmt_machines->fetchAll();

    // Λίστα χειριστών για επισκόπηση στο τέλος της σελίδας.
    $stmt_operators = $pdo->query("SELECT * FROM operators ORDER BY last_name, first_name");
    $operators = $stmt_operators->fetchAll();
} catch (\PDOException $e) {
    die("Σφάλμα κατά την ανάκτηση δεδομένων: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Διαχείριση Αδειών & Χειριστών</title>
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
                    <li><a href="index.php">Αρχική</a></li>
                    <li><a href="add_machine.php">Νέο Μηχάνημα</a></li>
                    <li><a href="add_permit.php" class="active">Άδειες & Χειριστές</a></li>
                    <li><a href="operators.php">Ανάθεση Χειριστή</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Κύριο Περιεχόμενο -->
    <main>
        
        <!-- Τίτλος Σελίδας -->
        <div class="page-header">
            <h1>Άδειες Λειτουργίας & Χειριστές</h1>
            <p>Καταχώρηση αδειών καταλληλότητας μηχανημάτων και διαχείριση των πιστοποιημένων χειριστών.</p>
        </div>

        <!-- Διάταξη Δύο Στηλών για Φόρμες -->
        <div class="form-layout" style="margin-bottom: 2rem;">
            
            <!-- Στήλη 1: Φόρμα Προσθήκης Άδειας Λειτουργίας -->
            <div class="form-card">
                <div class="form-title">📝 Έκδοση Άδειας Καταλληλότητας</div>
                
                <?php if (!empty($error_permit)): ?>
                    <div class="alert-msg alert-danger">
                        ❌ <?php echo htmlspecialchars($error_permit); ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($success_permit)): ?>
                    <div class="alert-msg alert-success">
                        ✅ <?php echo htmlspecialchars($success_permit); ?>
                    </div>
                <?php endif; ?>

                <form action="add_permit.php" method="POST">
                    <input type="hidden" name="action" value="add_permit">
                    
                    <div class="form-group">
                        <label for="machine_id">Επιλογή Μηχανήματος *</label>
                        <select id="machine_id" name="machine_id" required>
                            <option value="">Επιλέξτε Μηχάνημα...</option>
                            <?php foreach ($machines as $m): ?>
                                <option value="<?php echo $m['id']; ?>" <?php echo (($_POST['machine_id'] ?? 0) == $m['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($m['name']); ?> (<?php echo htmlspecialchars($m['serial_number']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="permit_number">Αριθμός Άδειας *</label>
                        <input type="text" id="permit_number" name="permit_number" required placeholder="π.χ. PRM-2025-099" value="<?php echo htmlspecialchars($_POST['permit_number'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="inspector_name">Επιθεωρητής / Ελεγκτής *</label>
                        <input type="text" id="inspector_name" name="inspector_name" required placeholder="Ονοματεπώνυμο" value="<?php echo htmlspecialchars($_POST['inspector_name'] ?? ''); ?>">
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="issue_date">Ημ. Έκδοσης *</label>
                            <input type="date" id="issue_date" name="issue_date" required value="<?php echo htmlspecialchars($_POST['issue_date'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="expiry_date">Ημ. Λήξης *</label>
                            <input type="date" id="expiry_date" name="expiry_date" required value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn full-width" style="margin-top: 1rem;">💾 Καταχώρηση Άδειας</button>
                </form>
            </div>

            <!-- Στήλη 2: Φόρμα Προσθήκης Χειριστή -->
            <div class="form-card">
                <div class="form-title">👤 Εγγραφή Νέου Χειριστή</div>
                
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

                <form action="add_permit.php" method="POST">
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
                    </div>

                    <div class="form-group">
                        <label for="license_number">Αριθμός Επαγγελματικής Άδειας *</label>
                        <input type="text" id="license_number" name="license_number" required placeholder="π.χ. LIC-CNC-003" value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="license_type">Ειδικότητα / Τύπος Άδειας *</label>
                        <select id="license_type" name="license_type" required>
                            <option value="">Επιλέξτε Πιστοποίηση...</option>
                            <?php foreach ($allowed_license_types as $lt): ?>
                                <option value="<?php echo $lt; ?>" <?php echo (($_POST['license_type'] ?? '') === $lt) ? 'selected' : ''; ?>><?php echo $lt; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="license_expiry_date">Ημερομηνία Λήξης Πιστοποιητικού *</label>
                        <input type="date" id="license_expiry_date" name="license_expiry_date" required value="<?php echo htmlspecialchars($_POST['license_expiry_date'] ?? ''); ?>">
                    </div>

                    <button type="submit" class="btn full-width">💾 Εγγραφή Χειριστή</button>
                </form>
            </div>

        </div>

        <!-- Πίνακας Χειριστών (Λίστα Χειριστών στο κάτω μέρος) -->
        <div class="page-header" style="margin-top: 3rem;">
            <h2>Λίστα Εγγεγραμμένων Χειριστών</h2>
            <p>Επισκόπηση του διαθέσιμου τεχνικού προσωπικού και της κατάστασης της άδειας εργασίας τους.</p>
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
                            
                            // Η τελική ένδειξη στον πίνακα υπολογίζεται ξανά κατά την προβολή,
                            // ώστε να είναι σωστή ακόμα και αν έχουν περάσει ημέρες από την καταχώρηση.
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
