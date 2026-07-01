<?php
require_once 'config.php';
require_once 'auth_check.php';
$pageTitle = "Registration Monitoring";

$events = $conn->query("SELECT evCode, evName, evRFee FROM events ORDER BY evName ASC");

$selectedEvent = trim($_GET['evName'] ?? '');
$rows = [];
$countA = 0;
$sumB = 0;
$totalDiscount = 0;
$evRFee = 0;

if ($selectedEvent !== '') {
    // get the event's registration fee (used in aggregate formula a*evRFee - b)
    $stmt = $conn->prepare("SELECT evRFee FROM events WHERE evName = ?");
    $stmt->bind_param("s", $selectedEvent);
    $stmt->execute();
    $evRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $evRFee = $evRow ? $evRow['evRFee'] : 0;

    // filtered registration records
    $stmt = $conn->prepare("
        SELECT e.evName, CONCAT(p.partFName, ' ', p.partLName) AS fullname,
               r.regDate, r.regFPaid
        FROM registration r
        JOIN participants p ON r.partID = p.partID
        JOIN events e ON p.evCode = e.evCode
        WHERE e.evName = ?
        ORDER BY r.regDate DESC
    ");
    $stmt->bind_param("s", $selectedEvent);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($r = $result->fetch_assoc()) {
        $rows[] = $r;
    }
    $stmt->close();

    // Aggregate functions
    // a. count() - number of records
    $countA = count($rows);

    // b. sum() - total registration fees paid
    $sumB = array_sum(array_column($rows, 'regFPaid'));

    // c. (a * evRFee) - b - total amount of discounts
    $totalDiscount = ($countA * $evRFee) - $sumB;
}

require_once 'header.php';
?>

<h3 class="navy-text fw-bold mb-4"><i class="bi bi-bar-chart"></i> Events Registration Monitoring</h3>

<!-- FILTER -->
<div class="card mb-4">
    <div class="card-header card-header-navy">Filter by Event's Name</div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <select name="evName" class="form-select" required>
                    <option value="">-- Select Event --</option>
                    <?php while ($ev = $events->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($ev['evName']) ?>"
                            <?= $selectedEvent === $ev['evName'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ev['evName']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-navy w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedEvent !== ''): ?>

<!-- RESULTS TABLE -->
<div class="card mb-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Event's Name</th>
                    <th>Participant's Full Name</th>
                    <th>Registration Date</th>
                    <th>Registration Fee Paid</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['evName']) ?></td>
                            <td><?= htmlspecialchars($r['fullname']) ?></td>
                            <td><?= date("M d, Y", strtotime($r['regDate'])) ?></td>
                            <td>₱<?= number_format($r['regFPaid'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">No registration records for this event.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- AGGREGATES -->
<div class="row g-3">
    <div class="col-md-4">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Number of Records — count()</div>
            <div class="fs-3 fw-bold"><?= $countA ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Total Registration Fees Paid — sum()</div>
            <div class="fs-3 fw-bold">₱<?= number_format($sumB, 2) ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Total Amount of Discounts — (a &times; evRFee) − b</div>
            <div class="fs-3 fw-bold">₱<?= number_format($totalDiscount, 2) ?></div>
        </div>
    </div>
</div>

<?php endif; ?>

<?php require_once 'footer.php'; ?>
