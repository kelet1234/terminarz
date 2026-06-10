<?php
$dataFile = __DIR__ . '/events.json';
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([]), LOCK_EX);
}

$events = json_decode(file_get_contents($dataFile), true) ?: [];
$message = '';
$error = '';
$editEvent = null;

function saveEvents(array $events, string $dataFile): void {
    file_put_contents($dataFile, json_encode(array_values($events), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $id = trim($_POST['id'] ?? '');

    if ($action === 'delete') {
        $events = array_filter($events, fn($event) => $event['id'] !== $id);
        saveEvents($events, $dataFile);
        header('Location: ' . $_SERVER['PHP_SELF'] . '?status=deleted');
        exit;
    }

    if ($title === '' || $date === '') {
        $error = 'Nazwa i data wydarzenia są wymagane.';
    } else {
        if ($action === 'save' && $id !== '') {
            foreach ($events as &$event) {
                if ($event['id'] === $id) {
                    $event['title'] = $title;
                    $event['date'] = $date;
                    $event['time'] = $time;
                    $event['description'] = $description;
                    break;
                }
            }
            unset($event);
            saveEvents($events, $dataFile);
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=updated');
            exit;
        }

        if ($action === 'save') {
            $events[] = [
                'id' => bin2hex(random_bytes(8)),
                'title' => $title,
                'date' => $date,
                'time' => $time,
                'description' => $description,
            ];
            saveEvents($events, $dataFile);
            header('Location: ' . $_SERVER['PHP_SELF'] . '?status=created');
            exit;
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = trim($_GET['edit']);
    foreach ($events as $event) {
        if ($event['id'] === $editId) {
            $editEvent = $event;
            break;
        }
    }
}

$status = $_GET['status'] ?? '';
if ($status === 'created') {
    $message = 'Wydarzenie zostało dodane.';
} elseif ($status === 'updated') {
    $message = 'Wydarzenie zostało zaktualizowane.';
} elseif ($status === 'deleted') {
    $message = 'Wydarzenie zostało usunięte.';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminarz</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="page-grid">
            <main class="main-content">

        <?php if ($message): ?>
            <div class="alert success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="card">
            <h2><?= $editEvent ? 'Edytuj wydarzenie' : 'Dodaj wydarzenie' ?></h2>
            <form method="post">
                <input type="hidden" name="action" value="save">
                <?php if ($editEvent): ?>
                    <input type="hidden" name="id" value="<?= htmlspecialchars($editEvent['id'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <label>Temat
                    <input type="text" name="title" value="<?= htmlspecialchars($editEvent['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <label>Data
                    <input type="date" name="date" value="<?= htmlspecialchars($editEvent['date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </label>
                <!-- Godzina nie jest wymagana - pole usunięte -->
                <label>Opis
                    <textarea name="description"><?= htmlspecialchars($editEvent['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </label>
                <div class="actions">
                    <button type="submit"><?= $editEvent ? 'Zapisz zmiany' : 'Dodaj wydarzenie' ?></button>
                    <?php if ($editEvent): ?>
                        <a class="button secondary" href="<?= $_SERVER['PHP_SELF'] ?>">Anuluj</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Kalendarz</h2>
            <div id="calendar-controls">
                <button id="prevMonth" class="button small">Poprzedni</button>
                <div id="currentMonth" style="display:inline-block; margin:0 12px; font-weight:700"></div>
                <button id="nextMonth" class="button small">Następny</button>
            </div>
            <div id="calendar"></div>
        </section>
            </main>

            <aside class="sidebar-panel">
                <section class="card sidebar-card">
                    <h2>Lista wydarzeń (szybki podgląd)</h2>
            <?php if (count($events) === 0): ?>
                <p>Brak zapisanych wydarzeń. Dodaj nowe wydarzenie powyżej lub kliknij dzień w kalendarzu.</p>
            <?php else: ?>
                <div class="events">
                    <?php usort($events, fn($a, $b) => strcmp($a['date'], $b['date'])); ?>
                    <?php foreach ($events as $event): ?>
                        <article class="event">
                            <div>
                                <h3><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="meta"><?= htmlspecialchars($event['date'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if ($event['description']): ?>
                                    <p><?= nl2br(htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="event-actions">
                                <button type="button" class="button small" onclick="showEvent('<?= htmlspecialchars($event['id'], ENT_QUOTES, 'UTF-8') ?>')">Pokaż</button>
                                <a class="button small" href="?edit=<?= urlencode($event['id']) ?>">Edytuj</a>
                                <form method="post">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($event['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="button small danger">Usuń</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
                </section>
            </aside>
        </div>
    </div>
    <script>
        window.TERM_EVENTS = <?= json_encode($events, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="calendar.js" defer></script>
</body>
</html>

