<?php
require_once 'config.php';
require_once 'auth_check.php';

$pageTitle = "Dashboard";

// quick stats
$evCount = $conn->query("SELECT COUNT(*) c FROM events")->fetch_assoc()['c'];
$partCount = $conn->query("SELECT COUNT(*) c FROM participants")->fetch_assoc()['c'];
$regCount = $conn->query("SELECT COUNT(*) c FROM registration")->fetch_assoc()['c'];
$totalCollected = $conn->query("SELECT COALESCE(SUM(regFPaid),0) s FROM registration")->fetch_assoc()['s'];

require_once 'header.php';
?>

<h3 class="navy-text fw-bold mb-4">Dashboard</h3>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Events</div>
            <div class="fs-3 fw-bold"><?= $evCount ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Participants</div>
            <div class="fs-3 fw-bold"><?= $partCount ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Registrations</div>
            <div class="fs-3 fw-bold"><?= $regCount ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-box p-3">
            <div class="small text-uppercase opacity-75">Total Collected</div>
            <div class="fs-3 fw-bold">₱<?= number_format($totalCollected, 2) ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-3">
        <a href="events.php" class="card dashboard-card p-4 text-center h-100">
            <i class="bi bi-calendar-event dashboard-icon mb-2"></i>
            <h5>Events Management</h5>
            <p class="text-muted small mb-0">Add, search, update, delete, and view events.</p>
        </a>
    </div>
    <div class="col-md-3">
        <a href="participants.php" class="card dashboard-card p-4 text-center h-100">
            <i class="bi bi-people dashboard-icon mb-2"></i>
            <h5>Participants Management</h5>
            <p class="text-muted small mb-0">Add, search, update, delete, and view participants.</p>
        </a>
    </div>
    <div class="col-md-3">
        <a href="registration.php" class="card dashboard-card p-4 text-center h-100">
            <i class="bi bi-pencil-square dashboard-icon mb-2"></i>
            <h5>Participant Registration</h5>
            <p class="text-muted small mb-0">Register participants and compute fees paid.</p>
        </a>
    </div>
    <div class="col-md-3">
        <a href="monitoring.php" class="card dashboard-card p-4 text-center h-100">
            <i class="bi bi-bar-chart dashboard-icon mb-2"></i>
            <h5>Registration Monitoring</h5>
            <p class="text-muted small mb-0">Filter by event and view aggregate totals.</p>
        </a>
    </div>
</div>

<?php require_once 'footer.php'; ?>
