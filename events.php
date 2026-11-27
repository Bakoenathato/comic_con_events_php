<?php
// events.php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// Handle Event Sign-Up (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $eventId = (int) $_POST['event_id'];

    try {
        $pdo->beginTransaction();

        // Lock the event row to prevent concurrent overbooking
        $stmt = $pdo->prepare('SELECT title, capacity FROM events WHERE id = ? FOR UPDATE');
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();

        if (!$event) {
            throw new Exception('Event not found.');
        }

        // Check if user is already registered
        $checkStmt = $pdo->prepare('SELECT 1 FROM registrations WHERE user_id = ? AND event_id = ?');
        $checkStmt->execute([$userId, $eventId]);
        if ($checkStmt->fetch()) {
            throw new Exception('You are already signed up for "' . $event['title'] . '".');
        }

        // Count current registrations
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ?');
        $countStmt->execute([$eventId]);
        $bookedCount = (int) $countStmt->fetchColumn();

        if ($bookedCount >= (int) $event['capacity']) {
            throw new Exception('Sorry, "' . $event['title'] . '" is now full.');
        }

        // Register the user
        $insertStmt = $pdo->prepare('INSERT INTO registrations (user_id, event_id) VALUES (?, ?)');
        $insertStmt->execute([$userId, $eventId]);

        $pdo->commit();
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Successfully signed up for "' . $event['title'] . '"!'];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = ['type' => 'error', 'text' => $e->getMessage()];
    }

    // Post/Redirect/Get to prevent duplicate form submissions on refresh
    header('Location: events.php');
    exit;
}

// Fetch all events, total registrations per event, and whether current user is booked
$sql = '
    SELECT
        e.id,
        e.title,
        e.description,
        e.event_date,
        e.capacity,
        COUNT(r.user_id) AS booked_count,
        MAX(CASE WHEN r.user_id = :user_id THEN 1 ELSE 0 END) AS is_booked
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    GROUP BY e.id
    ORDER BY e.event_date ASC
';
$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $userId]);
$events = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Events</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; color: #1f2937; }
        nav { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e5e7eb; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; text-decoration: none; color: #2563eb; font-weight: 600; }
        nav a.active { text-decoration: underline; }
        .flash { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1.5rem; }
        .flash.success { background: #dcfce7; color: #166534; }
        .flash.error { background: #fee2e2; color: #991b1b; }
        .event-card { border: 1px solid #d1d5db; border-radius: 8px; padding: 1.25rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
        .event-info h3 { margin: 0 0 0.35rem 0; }
        .event-meta { font-size: 0.9rem; color: #4b5563; margin-bottom: 0.5rem; }
        .capacity-badge { display: inline-block; font-size: 0.85rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 999px; background: #eff6ff; color: #1d4ed8; }
        .capacity-badge.full { background: #fef2f2; color: #b91c1c; }
        button { padding: 0.55rem 1.1rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; background: #2563eb; color: white; }
        button:disabled { background: #9ca3af; cursor: not-allowed; }
        .booked-label { font-weight: 600; color: #15803d; padding: 0.5rem 0.75rem; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; }
    </style>
</head>
<body>

<nav>
    <div>
        <a href="events.php" class="active">Available Events</a>
        <a href="my_bookings.php">My Bookings</a>
    </div>
    <div>
        <span>Logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        <a href="logout.php" style="margin-left: 1rem; color: #dc2626;">Log Out</a>
    </div>
</nav>

<h1>Available Events</h1>

<?php if ($flash): ?>
    <div class="flash <?= htmlspecialchars($flash['type']) ?>">
        <?= htmlspecialchars($flash['text']) ?>
    </div>
<?php endif; ?>

<?php if (empty($events)): ?>
    <p>No events are currently scheduled.</p>
<?php else: ?>
    <?php foreach ($events as $event): ?>
        <?php
            $capacity = (int) $event['capacity'];
            $booked = (int) $event['booked_count'];
            $spacesLeft = max(0, $capacity - $booked);
            $isBooked = (bool) $event['is_booked'];
            $isFull = $spacesLeft === 0;
        ?>
        <div class="event-card">
            <div class="event-info">
                <h3><?= htmlspecialchars($event['title']) ?></h3>
                <div class="event-meta">
                    <?= date('F j, Y \a\t g:i A', strtotime($event['event_date'])) ?>
                </div>
                <p style="margin: 0.5rem 0;"><?= htmlspecialchars($event['description']) ?></p>
                <span class="capacity-badge <?= $isFull ? 'full' : '' ?>">
                    <?= $spacesLeft ?> of <?= $capacity ?> spaces available
                </span>
            </div>

            <div>
                <?php if ($isBooked): ?>
                    <span class="booked-label">Registered</span>
                <?php elseif ($isFull): ?>
                    <button type="button" disabled>Event Full</button>
                <?php else: ?>
                    <form method="POST" action="events.php">
                        <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                        <button type="submit">Sign Up</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
