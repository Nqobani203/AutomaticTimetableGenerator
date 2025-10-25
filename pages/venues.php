<?php
$pageTitle = "Venues";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$notice = "";
$editData = null;

// ✅ CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $capacity = (int) $_POST['capacity'];
    $type = trim($_POST['type']);
    $location = trim($_POST['location']);

    if (isset($_POST['update_id'])) {
        // Update existing venue
        $id = (int) $_POST['update_id'];
        $stmt = $mysqli->prepare("UPDATE venues SET name=?, capacity=?, type=?, location=? WHERE venue_id=?");
        $stmt->bind_param('sissi', $name, $capacity, $type, $location, $id);
        if ($stmt->execute()) {
            $notice = "Venue updated successfully.";
        } else {
            $notice = "Error updating: " . $stmt->error;
        }
        $stmt->close();
    } else {
        // Create new venue
        $stmt = $mysqli->prepare("INSERT INTO venues (name, capacity, type, location) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            die("SQL error: " . $mysqli->error);
        }
        $stmt->bind_param('siss', $name, $capacity, $type, $location);
        if ($stmt->execute()) {
            $notice = "Venue created successfully.";
        } else {
            $notice = "Error creating: " . $stmt->error;
        }
        $stmt->close();
    }
}

// ✅ DELETE
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $mysqli->query("DELETE FROM venues WHERE venue_id = $id");
    $notice = "Venue deleted successfully.";
}

// ✅ EDIT (fetch one record)
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $res = $mysqli->query("SELECT * FROM venues WHERE venue_id = $id");
    $editData = $res->fetch_assoc();
}

// ✅ FETCH ALL
$res = $mysqli->query("SELECT * FROM venues ORDER BY venue_id DESC");
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <h2 class="mb-0">Venues</h2>
  <?php if ($notice): ?>
    <span class="badge text-bg-success"><?= htmlspecialchars($notice) ?></span>
  <?php endif; ?>
</div>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <form method="post" class="row g-3">

      <div class="col-md-6">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" required
               value="<?= htmlspecialchars($editData['name'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Capacity</label>
        <input type="number" name="capacity" class="form-control" required step="1"
               value="<?= htmlspecialchars($editData['capacity'] ?? '') ?>">
      </div>

      <div class="col-md-6">
        <label class="form-label">Type</label>
        <select name="type" class="form-select" required>
          <option value="">-- Select --</option>
          <?php
          foreach (['lecture', 'lab', 'tutorial', 'other'] as $t):
              $selected = ($editData && $editData['type'] === $t) ? 'selected' : '';
          ?>
              <option value="<?= $t ?>" <?= $selected ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="form-label">Location (optional)</label>
        <input type="text" name="location" class="form-control"
               value="<?= htmlspecialchars($editData['location'] ?? '') ?>">
      </div>

      <div class="col-12">
        <?php if ($editData): ?>
          <input type="hidden" name="update_id" value="<?= (int)$editData['venue_id'] ?>">
          <button class="btn btn-warning" type="submit">Update</button>
          <a href="venues.php" class="btn btn-secondary">Cancel</a>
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
          <th>Name</th>
          <th>Capacity</th>
          <th>Type</th>
          <th>Location</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $res->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['venue_id']) ?></td>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['capacity']) ?></td>
            <td><?= htmlspecialchars(ucfirst($row['type'])) ?></td>
            <td><?= htmlspecialchars($row['location']) ?></td>
            <td class="text-end">
              <a href="?edit=<?= (int)$row['venue_id'] ?>" class="btn btn-sm btn-outline-warning">Edit</a>
              <a href="?delete=<?= (int)$row['venue_id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this venue?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . "/../includes/footer.php"; ?>
