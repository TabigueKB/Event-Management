<?php
require_once 'config.php';
require_once 'auth_check.php';
$pageTitle = "Participants Management";

$editPart = null;
$msg = "";
$msgType = "success";

// ---------- ADD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_part'])) {
    $evCode    = $_POST['evCode'];
    $partFName = trim($_POST['partFName']);
    $partLName = trim($_POST['partLName']);
    $partDRate = $_POST['partDRate'];

    $stmt = $conn->prepare("INSERT INTO participants (evCode, partFName, partLName, partDRate) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issd", $evCode, $partFName, $partLName, $partDRate);
    if ($stmt->execute()) {
        $msg = "Participant added successfully.";
    } else {
        $msg = "Error adding participant: " . $conn->error;
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_part'])) {
    $partID    = $_POST['partID'];
    $evCode    = $_POST['evCode'];
    $partFName = trim($_POST['partFName']);
    $partLName = trim($_POST['partLName']);
    $partDRate = $_POST['partDRate'];

    $stmt = $conn->prepare("UPDATE participants SET evCode=?, partFName=?, partLName=?, partDRate=? WHERE partID=?");
    $stmt->bind_param("issdi", $evCode, $partFName, $partLName, $partDRate, $partID);
    if ($stmt->execute()) {
        $msg = "Participant updated successfully.";
    } else {
        $msg = "Error updating participant: " . $conn->error;
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $partID = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM participants WHERE partID=?");
    $stmt->bind_param("i", $partID);
    if ($stmt->execute()) {
        $msg = "Participant deleted successfully.";
    } else {
        $msg = "Cannot delete: this participant may still have registration records.";
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- LOAD FOR EDIT ----------
if (isset($_GET['edit'])) {
    $partID = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM participants WHERE partID=?");
    $stmt->bind_param("i", $partID);
    $stmt->execute();
    $editPart = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// events for dropdown
$events = $conn->query("SELECT evCode, evName FROM events ORDER BY evName ASC");

// ---------- SEARCH ----------
$search = trim($_GET['search'] ?? '');
$sql = "SELECT p.*, e.evName FROM participants p JOIN events e ON p.evCode = e.evCode";
if ($search !== '') {
    $like = "%$search%";
    $stmt = $conn->prepare($sql . " WHERE p.partFName LIKE ? OR p.partLName LIKE ? ORDER BY p.partLName ASC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql . " ORDER BY p.partLName ASC");
}

require_once 'header.php';
?>

<h3 class="navy-text fw-bold mb-4"><i class="bi bi-people"></i> Participants Management</h3>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card mb-4">
    <div class="card-header card-header-navy">
        <?= $editPart ? "Update Participant" : "Add New Participant" ?>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?php if ($editPart): ?>
                <input type="hidden" name="partID" value="<?= $editPart['partID'] ?>">
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label">Event</label>
                <select name="evCode" class="form-select" required>
                    <option value="">-- Select Event --</option>
                    <?php $events->data_seek(0); while ($ev = $events->fetch_assoc()): ?>
                        <option value="<?= $ev['evCode'] ?>"
                            <?= (isset($editPart['evCode']) && $editPart['evCode'] == $ev['evCode']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($ev['evName']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">First Name</label>
                <input type="text" name="partFName" class="form-control" required
                       value="<?= htmlspecialchars($editPart['partFName'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="partLName" class="form-control" required
                       value="<?= htmlspecialchars($editPart['partLName'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Discount Amount</label>
                <input type="number" step="0.01" min="0" name="partDRate" class="form-control"
                       value="<?= htmlspecialchars($editPart['partDRate'] ?? '0') ?>">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <?php if ($editPart): ?>
                    <button type="submit" name="update_part" class="btn btn-navy w-100">Save</button>
                <?php else: ?>
                    <button type="submit" name="add_part" class="btn btn-navy w-100">Add</button>
                <?php endif; ?>
            </div>
        </form>
        <?php if ($editPart): ?>
            <a href="participants.php" class="btn btn-sm btn-outline-secondary mt-2">Cancel edit</a>
        <?php endif; ?>
    </div>
</div>

<!-- SEARCH -->
<form method="GET" class="d-flex mb-3" style="max-width:400px;">
    <input type="text" name="search" class="form-control me-2" placeholder="Search by first or last name..."
           value="<?= htmlspecialchars($search) ?>">
    <button class="btn btn-navy"><i class="bi bi-search"></i></button>
    <?php if ($search): ?><a href="participants.php" class="btn btn-outline-secondary ms-2">Clear</a><?php endif; ?>
</form>

<!-- LIST -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Event</th>
                    <th>Discount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $row['partID'] ?></td>
                            <td><?= htmlspecialchars($row['partFName'] . ' ' . $row['partLName']) ?></td>
                            <td><?= htmlspecialchars($row['evName']) ?></td>
                            <td>₱<?= number_format($row['partDRate'], 2) ?></td>
                            <td>
                                <a href="participants.php?edit=<?= $row['partID'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="participants.php?delete=<?= $row['partID'] ?>" class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Delete this participant? This will also delete their registration records.');">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">No participants found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
