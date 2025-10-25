<?php
$pageTitle = "Class-Modules Mapping";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$notice = "";
$errors = [];
$editData = null;

/* ✅ CREATE or UPDATE mapping */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
  $module_id = isset($_POST['module_id']) ? (int)$_POST['module_id'] : 0;
  $weekly_sessions = isset($_POST['weekly_sessions']) ? (int)$_POST['weekly_sessions'] : 0;

  if ($class_id <= 0) $errors[] = "Please select a valid Class.";
  if ($module_id <= 0) $errors[] = "Please select a valid Module.";
  if ($weekly_sessions <= 0) $errors[] = "Weekly sessions must be at least 1.";

  if (empty($errors)) {
    if (isset($_POST['update_id'])) {
      // --- UPDATE EXISTING MAPPING ---
      $id = (int)$_POST['update_id'];
      $stmt = $mysqli->prepare("UPDATE class_modules SET class_id=?, module_id=?, weekly_sessions=? WHERE class_module_id=?");
      $stmt->bind_param('iiii', $class_id, $module_id, $weekly_sessions, $id);
      if ($stmt->execute()) {
        $notice = "✅ Mapping updated successfully.";
      } else {
        $errors[] = "Update failed: " . $stmt->error;
      }
      $stmt->close();
    } else {
      // --- CREATE NEW MAPPING ---
      $chk = $mysqli->prepare("SELECT COUNT(*) AS cnt FROM class_modules WHERE class_id=? AND module_id=?");
      $chk->bind_param("ii", $class_id, $module_id);
      $chk->execute();
      $r = $chk->get_result()->fetch_assoc();
      $chk->close();

      if ((int)$r['cnt'] > 0) {
        $errors[] = "This Class is already mapped to that Module.";
      } else {
        $stmt = $mysqli->prepare("INSERT INTO class_modules (class_id, module_id, weekly_sessions) VALUES (?,?,?)");
        $stmt->bind_param('iii', $class_id, $module_id, $weekly_sessions);
        if ($stmt->execute()) {
          $notice = "✅ Mapping added successfully.";
        } else {
          $errors[] = "Insert failed: " . $stmt->error;
        }
        $stmt->close();
      }
    }
  }
}

/* ✅ DELETE mapping */
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  if ($id > 0) {
    $dstmt = $mysqli->prepare("DELETE FROM class_modules WHERE class_module_id=?");
    $dstmt->bind_param("i", $id);
    $dstmt->execute();
    if ($dstmt->affected_rows > 0) {
      $notice = "🗑️ Mapping deleted successfully.";
    } else {
      $errors[] = "Deletion failed or mapping not found.";
    }
    $dstmt->close();
  }
}

/* ✅ EDIT mapping (fetch one record) */
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $res = $mysqli->query("
        SELECT cm.*, cg.name AS class_name, cg.year_level, m.name AS module_name, m.code AS module_code
        FROM class_modules cm
        JOIN class_groups cg ON cg.class_id = cm.class_id
        JOIN modules m ON m.module_id = cm.module_id
        WHERE cm.class_module_id = $id
    ");
  $editData = $res->fetch_assoc();
}

/* ✅ Fetch all mappings (with joins) - UPDATED to include year_level */
$rows = $mysqli->query("
    SELECT cm.class_module_id, cm.weekly_sessions,
           cg.class_id, cg.name AS class_name, cg.year_level,
           m.module_id, m.code AS module_code, m.name AS module_name,
           l.lecturer_id, l.name AS lecturer_name
    FROM class_modules cm
    JOIN class_groups cg ON cg.class_id = cm.class_id
    JOIN modules m ON m.module_id = cm.module_id
    LEFT JOIN lecturers l ON m.lecturer_id = l.lecturer_id
    ORDER BY cg.name, m.code
");

/* ✅ Dropdown data */
$classes_res = $mysqli->query("SELECT class_id, name, year_level FROM class_groups ORDER BY name");
$modules_res = $mysqli->query("SELECT module_id, code, name FROM modules ORDER BY code");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Class ↔ Module Mapping</h2>
  <?php if ($notice): ?><span class="badge text-bg-success"><?= htmlspecialchars($notice) ?></span><?php endif; ?>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">

      <div class="col-md-5">
        <label class="form-label">Class</label>
        <select name="class_id" class="form-select" required>
          <option value="">-- Select Class --</option>
          <?php
          $classOpts = $mysqli->query("SELECT class_id, name, year_level FROM class_groups ORDER BY name");
          while ($c = $classOpts->fetch_assoc()):
            $sel = ($editData && $editData['class_id'] == $c['class_id']) ? 'selected' : '';
          ?>
            <option value="<?= (int)$c['class_id'] ?>" <?= $sel ?>>
              <?= htmlspecialchars($c['name'] . " — " . $c['year_level']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="col-md-5">
        <label class="form-label">Module</label>
        <select name="module_id" class="form-select" required>
          <option value="">-- Select Module --</option>
          <?php
          $modOpts = $mysqli->query("SELECT module_id, code, name FROM modules ORDER BY code");
          while ($m = $modOpts->fetch_assoc()):
            $sel = ($editData && $editData['module_id'] == $m['module_id']) ? 'selected' : '';
          ?>
            <option value="<?= (int)$m['module_id'] ?>" <?= $sel ?>>
              <?= htmlspecialchars($m['code'] . " — " . $m['name']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="col-md-2">
        <label class="form-label">Weekly Sessions</label>
        <input type="number" name="weekly_sessions" min="1" class="form-control" required
          value="<?= htmlspecialchars($editData['weekly_sessions'] ?? 1) ?>">
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['class_module_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="class_modules.php" class="btn btn-secondary">Cancel</a>
        <?php else: ?>
          <button class="btn btn-primary" name="create" value="1">Add Mapping</button>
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
          <th>Class</th>
          <th>Module</th>
          <th>Lecturer</th>
          <th>Weekly Sessions</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $rows->fetch_assoc()): ?>
          <tr>
            <td>
              <span class="fw-medium"><?= htmlspecialchars($row['class_name']) ?></span>
              <span class="badge text-bg-primary ms-1">Year <?= htmlspecialchars($row['year_level']) ?></span>
            </td>
            <td>
              <span class="badge text-bg-secondary"><?= htmlspecialchars($row['module_code']) ?></span> 
              <?= htmlspecialchars($row['module_name']) ?>
            </td>
            <td><?= htmlspecialchars($row['lecturer_name'] ?? 'Unassigned') ?></td>
            <td><?= (int)$row['weekly_sessions'] ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['class_module_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['class_module_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this mapping?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>