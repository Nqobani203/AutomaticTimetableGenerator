<?php
// pages/generate.php
$pageTitle = "Generate Timetable";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$log = [];

function logmsg($s) {
    global $log;
    $log[] = $s;
}

if (isset($_POST['run'])) {
    // Clear previous timetable
    $mysqli->query("TRUNCATE TABLE timetable");
    logmsg("Previous timetable cleared.");

    // Load data
    $classes = $mysqli->query("SELECT * FROM class_groups ORDER BY class_id")->fetch_all(MYSQLI_ASSOC);
    $slots   = $mysqli->query("SELECT * FROM slots ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri'), time_start")->fetch_all(MYSQLI_ASSOC);
    $venues  = $mysqli->query("SELECT * FROM venues ORDER BY capacity DESC")->fetch_all(MYSQLI_ASSOC);

    // Build maps for quick lookups
    $classSize = [];
    foreach ($classes as $c) { $classSize[(int)$c['class_id']] = (int)$c['size']; }

    // Fetch all class-module mappings with module lecturer
    $classModules = [];
    $cmRes = $mysqli->query("SELECT cm.class_module_id, cm.class_id, cm.module_id, cm.weekly_sessions, m.lecturer_id
                             FROM class_modules cm
                             JOIN modules m ON m.module_id = cm.module_id
                             ORDER BY cm.class_id");
    while ($r = $cmRes->fetch_assoc()) { $classModules[] = $r; }

    // Availability trackers
    $lect_busy = []; // lecturer_id => [slot_id=>true]
    $venue_busy = []; // venue_id => [slot_id=>true]
    $class_busy = []; // class_id => [slot_id=>true]

    // Prepared insert statement
    $ins = $mysqli->prepare("INSERT INTO timetable (class_id,module_id,lecturer_id,venue_id,slot_id) VALUES (?,?,?,?,?)");
    if (!$ins) {
        logmsg("Prepare failed: " . $mysqli->error);
    }

    $assigned = 0;
    // Greedy assignment: for each class-module, schedule weekly_sessions times
    foreach ($classModules as $cm) {
        $class_id = (int)$cm['class_id'];
        $module_id = (int)$cm['module_id'];
        $weekly = max(1, (int)$cm['weekly_sessions']);
        $preferred_lect = $cm['lecturer_id'] ? (int)$cm['lecturer_id'] : 0;

        for ($s = 0; $s < $weekly; $s++) {
            $placed = false;

            foreach ($slots as $slot) {
                $slot_id = (int)$slot['slot_id'];

                // class conflict?
                if (isset($class_busy[$class_id][$slot_id])) continue;

                // lecturer conflict?
                if ($preferred_lect && isset($lect_busy[$preferred_lect][$slot_id])) continue;

                // find venue with capacity >= class size and not busy
                $need = isset($classSize[$class_id]) ? $classSize[$class_id] : 0;
                $foundVenue = 0;
                foreach ($venues as $v) {
                    $vid = (int)$v['venue_id'];
                    $cap = (int)$v['capacity'];
                    if ($cap >= $need && !isset($venue_busy[$vid][$slot_id])) {
                        $foundVenue = $vid;
                        break;
                    }
                }

                if (!$foundVenue) continue; // try next slot

                // Determine lecturer: if module has no lecturer assigned, find any available lecturer (optional)
                $lect_id = $preferred_lect;
                if (!$lect_id) {
                    // Try to find a lecturer assigned to the module (shouldn't happen) or leave as 0 (will violate FK if null)
                    // We'll attempt to read from modules table
                    $lr = $mysqli->query("SELECT lecturer_id FROM modules WHERE module_id=" . $module_id)->fetch_assoc();
                    $lect_id = $lr ? (int)$lr['lecturer_id'] : 0;
                }

                // If still no lecturer, skip (or you can assign a fallback)
                if (!$lect_id) {
                    // We will still insert but lecturer_id must be valid (DB requires a lecturer_id). Skip placement and log.
                    logmsg("Skipping assignment for class {$class_id} module {$module_id}: no lecturer assigned.");
                    break 2; // exit slots loop and weekly loop for this mapping
                }

                // Execute insert using variables (bind by reference)
                $ins->bind_param('iiiii', $class_id, $module_id, $lect_id, $foundVenue, $slot_id);
                if ($ins->execute()) {
                    $assigned++;
                    $class_busy[$class_id][$slot_id] = true;
                    $lect_busy[$lect_id][$slot_id] = true;
                    $venue_busy[$foundVenue][$slot_id] = true;
                    $placed = true;
                    logmsg("Assigned Class {$class_id} Module {$module_id} to Venue {$foundVenue} Slot {$slot_id} (Lecturer {$lect_id})");
                    break; // go to next required session
                } else {
                    logmsg("Insert failed for class {$class_id} module {$module_id} slot {$slot_id}: " . $ins->error);
                }
            } // end slots loop

            if (!$placed) {
                logmsg("Could not place: class {$class_id} module {$module_id} (session ".($s+1)." of {$weekly})");
            }
        } // end weekly sessions
    } // end classModules loop

    if ($ins) $ins->close();
    logmsg("Total assigned sessions: {$assigned}");
}
?>

<h2>Generate Timetable</h2>

<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <p>Generate Timetable</p>
    <form method="post">
      <button class="btn btn-success" name="run" value="1">Run Generator</button>
      <a class="btn btn-outline-secondary" href="timetable.php">View Timetable</a>
    </form>
  </div>
</div>

<?php if (!empty($log)): ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <h5 class="card-title">Generation Log</h5>
      <pre class="mb-0"><?php foreach ($log as $ln) { echo htmlspecialchars($ln) . "\n"; } ?></pre>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . "/../includes/footer.php"; ?>
