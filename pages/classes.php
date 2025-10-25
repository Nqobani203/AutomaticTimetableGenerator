<?php
$pageTitle = "Classes (Student Groups)";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";
$notice = "";
$editData = null;
$errors = [];

// ✅ Create or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $year_level = (int)$_POST['year_level'];
    $size = (int)$_POST['size'];

    if (empty($name) || $year_level <= 0 || $size <= 0) {
        $errors[] = "Please fill in all fields correctly.";
    } else {
        if (isset($_POST['update_id']) && $_POST['update_id'] !== "") {
            // Editing existing record - Check if SAME CLASS has same year_level + size
            $id = (int)$_POST['update_id'];
            $chk = $mysqli->prepare("
                SELECT COUNT(*) AS cnt FROM class_groups 
                WHERE name = ? AND year_level = ? AND size = ? AND class_id <> ?
            ");
            $chk->bind_param("siii", $name, $year_level, $size, $id);
        } else {
            // Creating new record - Check if SAME CLASS has same year_level + size
            $chk = $mysqli->prepare("
                SELECT COUNT(*) AS cnt FROM class_groups 
                WHERE name = ? AND year_level = ? AND size = ?
            ");
            $chk->bind_param("sii", $name, $year_level, $size);
        }

        $chk->execute();
        $exists = (int)$chk->get_result()->fetch_assoc()['cnt'];
        $chk->close();

        if ($exists > 0) {
            $errors[] = "This class already has the same Year Level and Size combination.";
        } else {
            if (isset($_POST['update_id']) && $_POST['update_id'] !== "") {
                // ✅ Update existing
                $id = (int)$_POST['update_id'];
                $stmt = $mysqli->prepare("UPDATE class_groups SET name=?, year_level=?, size=? WHERE class_id=?");
                $stmt->bind_param('siii', $name, $year_level, $size, $id);
                if ($stmt->execute()) {
                    $notice = "Class updated successfully.";
                } else {
                    $errors[] = "Error updating: " . $stmt->error;
                }
                $stmt->close();
            } else {
                // ✅ Create new
                $stmt = $mysqli->prepare("INSERT INTO class_groups (name, year_level, size) VALUES (?, ?, ?)");
                $stmt->bind_param('sii', $name, $year_level, $size);
                if ($stmt->execute()) {
                    $notice = "Class created successfully.";
                } else {
                    $errors[] = "Error creating: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// ✅ Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $mysqli->query("DELETE FROM class_groups WHERE class_id = $id");
    $notice = "Class deleted successfully.";
}

// ✅ Edit (fetch record)
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = $mysqli->query("SELECT * FROM class_groups WHERE class_id = $id");
    $editData = $res->fetch_assoc();
}

// ✅ Fetch all classes
$res = $mysqli->query("SELECT * FROM class_groups ORDER BY class_id DESC");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Classes (Student Groups)</h2>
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

      <div class="col-md-6">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" required
               value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Year Level</label>
        <input type="number" name="year_level" class="form-control" required step="1"
               value="<?= htmlspecialchars($editData['year_level'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Size (students)</label>
        <input type="number" name="size" class="form-control" required step="1"
               value="<?= htmlspecialchars($editData['size'] ?? '') ?>">
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['class_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="classes.php" class="btn btn-secondary">Cancel</a>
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
          <th>Class ID</th>
          <th>Name</th>
          <th>Year Level</th>
          <th>Size</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['class_id']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['year_level']) ?></td>
            <td><?= htmlspecialchars($row['size']) ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['class_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['class_id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this class?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>
