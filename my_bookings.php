<?php
// my_bookings.php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// Handle Cancellation (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_event_id'])) {
    $eventId = (int) $_POST['cancel_event_id'];

    $stmt = $pdo->prepare('DELETE FROM registrations WHERE user_id = ? AND event_id = ?');
    $stmt->execute([$userId, $eventId]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Your booking has been canceled.'];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Booking not found or already canceled.'];
    }

    header('Location: my_bookings.php');
    exit;
}

// Fetch user's booked events
$sql = '
    SELECT
        e.id,
        e.title,
        e.description,
        e.event_date,
        r.registered_at
    FROM registrations r
    INNER JOIN events e ON r.event_id = e.id
    WHERE r.user_id = ?
    ORDER BY e.event_date ASC
';
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$myEvents = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Bookings</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; color: #1f2937; }
        nav { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; text-decoration: none; color: #2563eb; font-weight: 600; }
        nav a.active { text-decoration: underline; }
        .flash { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .flash.success { background: #dcfce7; color: #166534; }
        .flash.error { background: #fee2e2; color: #991b1b; }
        .booking-card { border: 1px solid #d1d5db; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .booking-info h3 { margin: 0 0 0.35rem 0; }
        .booking-meta { font-size: 0.9rem; color: #4b5563; }
        button.cancel-btn { padding: 0.55rem 1rem; border: 1px solid #dc2626; border-radius: 6px; font-weight: 600; cursor: pointer; background: white; color: #dc2626; }
        button.cancel-btn:hover { background: #fef2f2; }
    </style>
</head>
<body>

<nav>
    <div>
        <a href="events.php">Available Events</a>
        <a href="my_bookings.php" class="active">My Bookings</a>
    </div>
    <div>
        <span>Logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        <a href="logout.php" style="margin-left: 1rem; color: #dc2626;">Log Out</a>
    </div>
</nav>

<h1>My Event Bookings</h1>

<?php if ($flash): ?>
    <div class="flash <?= htmlspecialchars($flash['type']) ?>">
        <?= htmlspecialchars($flash['text']) ?>
    </div>
<?php endif; ?>

<?php if (empty($myEvents)): ?>
    <p>You haven't signed up for any events yet. <a href="events.php">Browse available events</a> to get started.</p>
<?php else: ?>
    <?php foreach ($myEvents as $event): ?>
        <div class="booking-card">
            <div class="booking-info">
                <h3><?= htmlspecialchars($event['title']) ?></h3>
                <div class="booking-meta">
                    <strong>Event Date:</strong> <?= date('F j, Y \a\t g:i A', strtotime($event['event_date'])) ?><br>
                    <strong>Booked On:</strong> <?= date('M j, Y \a\t g:i A', strtotime($event['registered_at'])) ?>
                </div>
                <p style="margin: 0.5rem 0 0 0;"><?= htmlspecialchars($event['description']) ?></p>
            </div>

            <div>
                <form method="POST" action="my_bookings.php" onsubmit="return confirm('Cancel your spot for this event?');">
                    <input type="hidden" name="cancel_event_id" value="<?= (int) $event['id'] ?>">
                    <button type="submit" class="cancel-btn">Cancel Booking</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
