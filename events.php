<?php
require_once 'config.php';
require_once 'auth_check.php';
$pageTitle = "Events Management";

$editEvent = null;
$msg = "";
$msgType = "success";

// ---------- ADD ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    $evName  = trim($_POST['evName']);
    $evDate  = $_POST['evDate'];
    $evVenue = trim($_POST['evVenue']);
    $evRFee  = $_POST['evRFee'];

    $stmt = $conn->prepare("INSERT INTO events (evName, evDate, evVenue, evRFee) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssd", $evName, $evDate, $evVenue, $evRFee);
    if ($stmt->execute()) {
        $msg = "Event added successfully.";
    } else {
        $msg = "Error adding event: " . $conn->error;
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {
    $evCode  = $_POST['evCode'];
    $evName  = trim($_POST['evName']);
    $evDate  = $_POST['evDate'];
    $evVenue = trim($_POST['evVenue']);
    $evRFee  = $_POST['evRFee'];

    $stmt = $conn->prepare("UPDATE events SET evName=?, evDate=?, evVenue=?, evRFee=? WHERE evCode=?");
    $stmt->bind_param("sssdi", $evName, $evDate, $evVenue, $evRFee, $evCode);
    if ($stmt->execute()) {
        $msg = "Event updated successfully.";
    } else {
        $msg = "Error updating event: " . $conn->error;
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- DELETE ----------
if (isset($_GET['delete'])) {
    $evCode = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM events WHERE evCode=?");
    $stmt->bind_param("i", $evCode);
    if ($stmt->execute()) {
        $msg = "Event deleted successfully.";
    } else {
        $msg = "Cannot delete: this event may still have participants linked to it.";
        $msgType = "danger";
    }
    $stmt->close();
}

// ---------- LOAD FOR EDIT ----------
if (isset($_GET['edit'])) {
    $evCode = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM events WHERE evCode=?");
    $stmt->bind_param("i", $evCode);
    $stmt->execute();
    $editEvent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// ---------- SEARCH ----------
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = "%$search%";
    $stmt = $conn->prepare("SELECT * FROM events WHERE evName LIKE ? OR evVenue LIKE ? ORDER BY evDate ASC");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM events ORDER BY evDate ASC");
}

require_once 'header.php';
?>

<h3 class="navy-text fw-bold mb-4"><i class="bi bi-calendar-event"></i> Events Management</h3>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card mb-4">
    <div class="card-header card-header-navy">
        <?= $editEvent ? "Update Event" : "Add New Event" ?>
    </div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?php if ($editEvent): ?>
                <input type="hidden" name="evCode" value="<?= $editEvent['evCode'] ?>">
            <?php endif; ?>

            <div class="col-md-4">
                <label class="form-label">Event Name</label>
                <input type="text" name="evName" class="form-control" required
                       value="<?= htmlspecialchars($editEvent['evName'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Event Date</label>
                <input type="date" name="evDate" class="form-control" required
                       value="<?= htmlspecialchars($editEvent['evDate'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Venue</label>
                <input type="text" name="evVenue" class="form-control" required
                       value="<?= htmlspecialchars($editEvent['evVenue'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Registration Fee</label>
                <input type="number" step="0.01" min="0" name="evRFee" class="form-control" required
                       value="<?= htmlspecialchars($editEvent['evRFee'] ?? '') ?>">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <?php if ($editEvent): ?>
                    <button type="submit" name="update_event" class="btn btn-navy w-100">Save</button>
                <?php else: ?>
                    <button type="submit" name="add_event" class="btn btn-navy w-100">Add</button>
                <?php endif; ?>
            </div>
        </form>
        <?php if ($editEvent): ?>
            <a href="events.php" class="btn btn-sm btn-outline-secondary mt-2">Cancel edit</a>
        <?php endif; ?>
    </div>
</div>

<!-- SEARCH -->
<form method="GET" class="d-flex mb-3" style="max-width:400px;">
    <input type="text" name="search" class="form-control me-2" placeholder="Search by name or venue..."
           value="<?= htmlspecialchars($search) ?>">
    <button class="btn btn-navy"><i class="bi bi-search"></i></button>
    <?php if ($search): ?><a href="events.php" class="btn btn-outline-secondary ms-2">Clear</a><?php endif; ?>
</form>

<!-- LIST -->
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Event Name</th>
                    <th>Date</th>
                    <th>Venue</th>
                    <th>Reg. Fee</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $row['evCode'] ?></td>
                            <td><?= htmlspecialchars($row['evName']) ?></td>
                            <td><?= date("M d, Y", strtotime($row['evDate'])) ?></td>
                            <td><?= htmlspecialchars($row['evVenue']) ?></td>
                            <td>₱<?= number_format($row['evRFee'], 2) ?></td>
                            <td>
                                <a href="events.php?edit=<?= $row['evCode'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="events.php?delete=<?= $row['evCode'] ?>" class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Delete this event? This will also delete linked participants and registrations.');">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No events found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
