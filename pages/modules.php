<?php
$pageTitle = "Modules";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$notice = "";
$editData = null;

// Handle Create / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $code = trim($_POST['code']);
  $name = trim($_POST['name']);
  $hours = (int)$_POST['hours_per_week'];
  $lecturer_id = (int)$_POST['lecturer_id'];

  if (isset($_POST['update_id'])) {
    // Update existing module
    $id = (int)$_POST['update_id'];
    $stmt = $mysqli->prepare("UPDATE modules SET code=?, name=?, hours_per_week=?, lecturer_id=? WHERE module_id=?");
    $stmt->bind_param('ssiii', $code, $name, $hours, $lecturer_id, $id);
    if ($stmt->execute()) {
      $notice = "Module updated successfully.";
    } else {
      $notice = "Error updating: " . $stmt->error;
    }
    $stmt->close();
  } else {
    // Create new module
    $stmt = $mysqli->prepare("INSERT INTO modules (code, name, hours_per_week, lecturer_id) VALUES (?,?,?,?)");
    $stmt->bind_param('ssii', $code, $name, $hours, $lecturer_id);
    if ($stmt->execute()) {
      $notice = "Module created successfully.";
    } else {
      $notice = "Error creating: " . $stmt->error;
    }
    $stmt->close();
  }
}

// Handle Delete
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $mysqli->query("DELETE FROM modules WHERE module_id=$id");
  $notice = "Module deleted successfully.";
}

// Handle Edit (fetch record)
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $res = $mysqli->query("SELECT * FROM modules WHERE module_id=$id");
  $editData = $res->fetch_assoc();
}

// Fetch all modules
$res = $mysqli->query("SELECT * FROM modules ORDER BY module_id DESC");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Modules</h2>
  <?php if ($notice): ?>
    <span class="badge text-bg-success"><?= htmlspecialchars($notice) ?></span>
  <?php endif; ?>
</div>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">

      <div class="col-md-6">
        <label class="form-label">Code</label>
        <input type="text" name="code" class="form-control" required value="<?= htmlspecialchars($editData['code'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Hours/Week</label>
        <input type="number" name="hours_per_week" class="form-control" required step="1" value="<?= htmlspecialchars($editData['hours_per_week'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Lecturer</label>
        <select name="lecturer_id" class="form-select" required>
          <option value="">-- Select --</option>
          <?php
          $lr = $mysqli->query("SELECT lecturer_id, name FROM lecturers ORDER BY name");
          while ($l = $lr->fetch_assoc()):
            $selected = ($editData && $editData['lecturer_id'] == $l['lecturer_id']) ? 'selected' : '';
          ?>
            <option value='<?= (int)$l['lecturer_id'] ?>' <?= $selected ?>><?= htmlspecialchars($l['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['module_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="modules.php" class="btn btn-secondary">Cancel</a>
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
          <th>Code</th>
          <th>Name</th>
          <th>Hours/Week</th>
          <th>Lecturer</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $res = $mysqli->query("
          SELECT m.*, l.name AS lecturer_name
          FROM modules m
          LEFT JOIN lecturers l ON m.lecturer_id = l.lecturer_id
          ORDER BY m.module_id DESC
        ");
        while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['module_id']) ?></td>
            <td><?= htmlspecialchars($row['code']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['hours_per_week']) ?></td>
            <td><?= htmlspecialchars($row['lecturer_name'] ?? '—') ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['module_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['module_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this module?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>
