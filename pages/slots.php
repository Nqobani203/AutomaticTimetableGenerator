<?php
$pageTitle = "Slots";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$notice = "";
$editData = null;

// ✅ CREATE OR UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $time_start = trim($_POST['time_start']);
  $time_end   = trim($_POST['time_end']);
  $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

  if (isset($_POST['update_id'])) {
    // --- UPDATE EXISTING SLOT ---
    $id = (int)$_POST['update_id'];
    $day = trim($_POST['day']);
    if ($day && $time_start && $time_end) {
      $stmt = $mysqli->prepare("UPDATE slots SET day=?, time_start=?, time_end=? WHERE slot_id=?");
      $stmt->bind_param('sssi', $day, $time_start, $time_end, $id);
      if ($stmt->execute()) {
        $notice = "✅ Slot updated successfully.";
      } else {
        $notice = "❌ Error updating: " . $stmt->error;
      }
      $stmt->close();
    }

  } else {
    // --- CREATE NEW SLOT (Auto fill all weekdays) ---
    if (empty($time_start) || empty($time_end)) {
      $notice = "❌ Please enter both start and end times.";
    } else {
      $inserted = 0;
      $skipped = 0;

      foreach ($days as $day) {
        // Check if slot already exists
        $check = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM slots WHERE day=? AND time_start=? AND time_end=?");
        $check->bind_param('sss', $day, $time_start, $time_end);
        $check->execute();
        $result = $check->get_result()->fetch_assoc();
        $check->close();

        if ($result['cnt'] > 0) {
          $skipped++;
          continue;
        }

        $stmt = $mysqli->prepare("INSERT INTO slots (day, time_start, time_end) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $day, $time_start, $time_end);
        if ($stmt->execute()) $inserted++;
        $stmt->close();
      }

      $notice = "✅ Added {$inserted} new slot(s). Skipped {$skipped} duplicate(s).";
    }
  }
}

// ✅ DELETE
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $mysqli->query("DELETE FROM slots WHERE slot_id = $id");
  $notice = "🗑️ Slot deleted successfully.";
}

// ✅ EDIT
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $res = $mysqli->query("SELECT * FROM slots WHERE slot_id = $id");
  $editData = $res->fetch_assoc();
}

// ✅ FETCH ALL
$res = $mysqli->query("
  SELECT * FROM slots
  ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri'), time_start ASC
");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Periods</h2>
  <?php if ($notice): ?><span class="badge text-bg-success"><?= htmlspecialchars($notice) ?></span><?php endif; ?>
</div>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">

      <?php if ($editData): ?>
        <!-- Edit mode: allow editing day too -->
        <div class="col-md-4">
          <label class="form-label">Day</label>
          <select name="day" class="form-select" required>
            <option value="">-- Select --</option>
            <?php foreach (['Mon','Tue','Wed','Thu','Fri'] as $d): ?>
              <option value="<?= $d ?>" <?= ($editData['day']===$d)?'selected':'' ?>><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php else: ?>
        <div class="col-md-12">
          <p class="small text-muted mb-1">When adding new slots, the time range will automatically apply to all weekdays (Mon–Fri).</p>
        </div>
      <?php endif; ?>

      <div class="col-md-4">
        <label class="form-label">Start Time</label>
        <input type="time" name="time_start" class="form-control" required
               value="<?= htmlspecialchars($editData['time_start'] ?? '') ?>">
      </div>

      <div class="col-md-4">
        <label class="form-label">End Time</label>
        <input type="time" name="time_end" class="form-control" required
               value="<?= htmlspecialchars($editData['time_end'] ?? '') ?>">
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['slot_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="slots.php" class="btn btn-secondary">Cancel</a>
        <?php else: ?>
          <button class="btn btn-primary" name="create" value="1">Save</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>ID</th>
          <th>Day</th>
          <th>Start Time</th>
          <th>End Time</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['slot_id']) ?></td>
            <td><?= htmlspecialchars($row['day']) ?></td>
            <td><?= htmlspecialchars($row['time_start']) ?></td>
            <td><?= htmlspecialchars($row['time_end']) ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['slot_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['slot_id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this slot?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>
