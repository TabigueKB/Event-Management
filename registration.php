<?php
require_once 'config.php';
require_once 'auth_check.php';
$pageTitle = "Participant Registration";

$msg = "";
$msgType = "success";

// ---------- REGISTER ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $partID   = $_POST['partID'];
    $regDate  = $_POST['regDate'];
    $regPMode = $_POST['regPMode'];

    // Fetch the participant's event fee and discount to compute regFPaid = evRFee - partDRate
    $stmt = $conn->prepare("SELECT p.partDRate, e.evRFee FROM participants p
                             JOIN events e ON p.evCode = e.evCode WHERE p.partID = ?");
    $stmt->bind_param("i", $partID);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $regFPaid = $row['evRFee'] - $row['partDRate'];
        if ($regFPaid < 0) $regFPaid = 0;

        $ins = $conn->prepare("INSERT INTO registration (partID, regDate, regFPaid, regPMode) VALUES (?, ?, ?, ?)");
        $ins->bind_param("isds", $partID, $regDate, $regFPaid, $regPMode);
        if ($ins->execute()) {
            $msg = "Participant registered successfully. Fee paid: ₱" . number_format($regFPaid, 2);
        } else {
            $msg = "Error registering participant: " . $conn->error;
            $msgType = "danger";
        }
        $ins->close();
    } else {
        $msg = "Selected participant not found.";
        $msgType = "danger";
    }
}

// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $regCode = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM registration WHERE regCode=?");
    $stmt->bind_param("i", $regCode);
    $stmt->execute();
    $msg = "Registration record deleted.";
    $stmt->close();
}

// participants for dropdown (with event + fee info for JS auto-calc)
$participants = $conn->query("
    SELECT p.partID, p.partFName, p.partLName, p.partDRate, e.evName, e.evRFee
    FROM participants p JOIN events e ON p.evCode = e.evCode
    ORDER BY p.partLName ASC
");

// transaction list arranged from latest to oldest
$transactions = $conn->query("
    SELECT r.regCode, r.regDate, r.regFPaid, r.regPMode,
           p.partFName, p.partLName, e.evName
    FROM registration r
    JOIN participants p ON r.partID = p.partID
    JOIN events e ON p.evCode = e.evCode
    ORDER BY r.regDate DESC, r.regCode DESC
");

require_once 'header.php';
?>

<h3 class="navy-text fw-bold mb-4"><i class="bi bi-pencil-square"></i> Participant Registration</h3>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- REGISTER FORM -->
<div class="card mb-4">
    <div class="card-header card-header-navy">Register a Participant to an Event</div>
    <div class="card-body">
        <form method="POST" class="row g-3" id="regForm">
            <div class="col-md-4">
                <label class="form-label">Participant</label>
                <select name="partID" id="partSelect" class="form-select" required onchange="calcFee()">
                    <option value="">-- Select Participant --</option>
                    <?php $participants->data_seek(0); while ($p = $participants->fetch_assoc()): ?>
                        <option value="<?= $p['partID'] ?>"
                                data-fee="<?= $p['evRFee'] ?>"
                                data-discount="<?= $p['partDRate'] ?>"
                                data-event="<?= htmlspecialchars($p['evName']) ?>">
                            <?= htmlspecialchars($p['partFName'] . ' ' . $p['partLName']) ?> (<?= htmlspecialchars($p['evName']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Registration Date</label>
                <input type="date" name="regDate" class="form-control" required value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Payment Mode</label>
                <select name="regPMode" class="form-select" required>
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Fee to Pay</label>
                <input type="text" id="feePreview" class="form-control" readonly value="₱0.00">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" name="register" class="btn btn-navy w-100">Register</button>
            </div>
        </form>
        <p class="text-muted small mt-2 mb-0">
            Fee is auto-computed as <strong>Event's Registration Fee − Participant's Discount Rate</strong>.
        </p>
    </div>
</div>

<!-- TRANSACTION LIST (latest to oldest) -->
<div class="card">
    <div class="card-header card-header-navy">Registration Transactions (Latest to Oldest)</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Reg. Code</th>
                    <th>Event</th>
                    <th>Participant</th>
                    <th>Date</th>
                    <th>Fee Paid</th>
                    <th>Mode</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions && $transactions->num_rows > 0): ?>
                    <?php while ($t = $transactions->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $t['regCode'] ?></td>
                            <td><?= htmlspecialchars($t['evName']) ?></td>
                            <td><?= htmlspecialchars($t['partFName'] . ' ' . $t['partLName']) ?></td>
                            <td><?= date("M d, Y", strtotime($t['regDate'])) ?></td>
                            <td>₱<?= number_format($t['regFPaid'], 2) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($t['regPMode']) ?></span></td>
                            <td>
                                <a href="registration.php?delete=<?= $t['regCode'] ?>" class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Delete this registration record?');">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">No registration records yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function calcFee() {
    const sel = document.getElementById('partSelect');
    const opt = sel.options[sel.selectedIndex];
    const fee = parseFloat(opt.getAttribute('data-fee') || 0);
    const discount = parseFloat(opt.getAttribute('data-discount') || 0);
    let net = fee - discount;
    if (net < 0) net = 0;
    document.getElementById('feePreview').value = '₱' + net.toFixed(2);
}
</script>

<?php require_once 'footer.php'; ?>
