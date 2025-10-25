<?php
$pageTitle = "Lecturers";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$notice = "";
$editData = null;

// Handle Create or Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $max_hours = (int)$_POST['max_hours_per_week'];

  if (isset($_POST['update_id'])) {
    // Update existing lecturer
    $id = (int)$_POST['update_id'];
    $stmt = $mysqli->prepare("UPDATE lecturers SET name=?, email=?, max_hours_per_week=? WHERE lecturer_id=?");
    $stmt->bind_param('ssii', $name, $email, $max_hours, $id);
    $stmt->execute();
    $stmt->close();
    $notice = "Lecturer updated successfully.";
  } else {
    // Create new
    $stmt = $mysqli->prepare("INSERT INTO lecturers (name,email,max_hours_per_week) VALUES (?,?,?)");
    $stmt->bind_param('ssi', $name, $email, $max_hours);
    $stmt->execute();
    $stmt->close();
    $notice = "Lecturer added successfully.";
  }
}

// Handle Delete
if (isset($_GET['delete'])) {
  $id = (int)$_GET['delete'];
  $mysqli->query("DELETE FROM lecturers WHERE lecturer_id=$id");
  $notice = "Lecturer deleted.";
}

// Handle Edit (fetch data)
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $res = $mysqli->query("SELECT * FROM lecturers WHERE lecturer_id=$id");
  $editData = $res->fetch_assoc();
}

// Fetch all lecturers
$res = $mysqli->query("SELECT * FROM lecturers ORDER BY lecturer_id DESC");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Lecturers</h2>
  <?php if ($notice): ?><span class="badge text-bg-success"><?= htmlspecialchars($notice) ?></span><?php endif; ?>
</div>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($editData['email'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Max Hours/Week</label>
        <input type="number" name="max_hours_per_week" class="form-control" step="1" required value="<?= htmlspecialchars($editData['max_hours_per_week'] ?? '') ?>">
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['lecturer_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="lecturers.php" class="btn btn-secondary">Cancel</a>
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
          <th>ID</th><th>Name</th><th>Email</th><th>Max Hours</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= $row['lecturer_id'] ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= htmlspecialchars($row['max_hours_per_week']) ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['lecturer_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['lecturer_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this lecturer?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>
