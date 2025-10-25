<?php
// Genetic Algorithm timetable generator
$pageTitle = "Generate Timetable (Genetic Algorithm)";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$log = [];
function logmsg($s) { global $log; $log[] = $s; }

// ===== CONFIG =====
$POP_SIZE = 50;          // population size
$GENERATIONS = 200;      // number of generations
$TOURNAMENT = 3;         // tournament size
$CROSSOVER_RATE = 0.85;  // crossover probability
$MUTATION_RATE = 0.12;   // mutation probability
$ELITISM = 1;            // keep top N

// Penalty weights (tunable)
$P_CONFLICT = 100;      // slot conflict (class/venue/lecturer)
$P_CAPACITY = 10;       // venue too small
$P_LECT_OVERLOAD = 50;  // lecturer exceeds max hours
// ==================

// Run GA when requested
if (isset($_POST['run'])) {
    logmsg("GA started: pop={$POP_SIZE}, gens={$GENERATIONS}");
    // Load data
    $classes = $mysqli->query("SELECT * FROM class_groups ORDER BY class_id")->fetch_all(MYSQLI_ASSOC);
    $slots   = $mysqli->query("SELECT * FROM slots ORDER BY time_start ASC")->fetch_all(MYSQLI_ASSOC);
    $venues  = $mysqli->query("SELECT * FROM venues ORDER BY capacity DESC")->fetch_all(MYSQLI_ASSOC);
    $lects   = $mysqli->query("SELECT * FROM lecturers")->fetch_all(MYSQLI_ASSOC);

    // Build lookup maps
    $classSize = []; foreach ($classes as $c) $classSize[(int)$c['class_id']] = (int)$c['size'];
    $venueCaps = []; foreach ($venues as $v) $venueCaps[(int)$v['venue_id']] = (int)$v['capacity'];
    $lectMax = []; foreach ($lects as $l) $lectMax[(int)$l['lecturer_id']] = (int)$l['max_hours_per_week'];

    // Get class_modules (each may require multiple weekly sessions)
    $cmRes = $mysqli->query("SELECT cm.class_module_id, cm.class_id, cm.module_id, cm.weekly_sessions, m.lecturer_id, m.hours_per_week AS module_hours
                             FROM class_modules cm
                             JOIN modules m ON m.module_id = cm.module_id
                             ORDER BY cm.class_id");
    $classModules = [];
    while ($r = $cmRes->fetch_assoc()) $classModules[] = $r;

    if (count($classModules) === 0) {
        logmsg("No class-module mappings found. Add mappings before running generator.");
        goto done_gen;
    }
    if (count($slots) === 0 || count($venues) === 0) {
        logmsg("Slots or venues missing. Add slots and venues first.");
        goto done_gen;
    }

    // Build gene pool: expand each class_module to N required sessions (so genes are sessions)
    $genes = []; // each gene = ['id'=>unique, 'class_id','module_id','lecturer_id','need_sessions']
    foreach ($classModules as $cm) {
        $need = max(1, (int)$cm['weekly_sessions']);
        for ($i=0;$i<$need;$i++) {
            $genes[] = [
                'class_module_id' => (int)$cm['class_module_id'],
                'class_id' => (int)$cm['class_id'],
                'module_id' => (int)$cm['module_id'],
                'lecturer_id' => isset($cm['lecturer_id']) ? (int)$cm['lecturer_id'] : 0
            ];
        }
    }
    $G = count($genes);
    logmsg("Genes (session slots to fill): {$G}");

    // Helper: random choice
    function rchoice($arr) { return $arr[random_int(0, count($arr)-1)]; }

    // Encode a chromosome as array of genes assignments: index => ['slot_id','venue_id','lecturer_id']
    // Functions: create_random_individual, compute_fitness, selection, crossover, mutate, repair_if_needed

    // Create random individual
    function create_individual($genes, $slots, $venues) {
        $ind = [];
        $slotIds = array_column($slots, 'slot_id');
        $venueIds = array_column($venues, 'venue_id');
        $sCount = count($slotIds);
        $vCount = count($venueIds);
        foreach ($genes as $idx => $g) {
            $slot = $slotIds[random_int(0, $sCount-1)];
            // pick venue that can possibly hold class later (we don't know class size here)
            $venue = $venueIds[random_int(0, $vCount-1)];
            // lecturer set from gene if present (0 means unknown)
            $lect = $g['lecturer_id'] ?? 0;
            $ind[$idx] = ['slot_id' => (int)$slot, 'venue_id' => (int)$venue, 'lecturer_id' => (int)$lect];
        }
        return $ind;
    }

    // Compute fitness (higher is better)
    function compute_fitness($ind, $genes, $classSize, $venueCaps, $lectMax, $P_CONFLICT, $P_CAPACITY, $P_LECT_OVERLOAD) {
        // trackers
        $class_slot = []; // class_id => slot_id => count
        $venue_slot = []; // venue_id => slot_id => count
        $lect_slot = [];  // lecturer_id => slot_id => count
        $lect_hours = []; // lecturer_id => hours assigned (we'll count 1 per gene; could be module_hours)
        $conflicts = 0;
        $capacity_miss = 0;

        foreach ($ind as $i => $assign) {
            $g = $genes[$i];
            $cid = $g['class_id'];
            $slot = $assign['slot_id'];
            $vid = $assign['venue_id'];
            $lid = $assign['lecturer_id'];

            // class-slot conflict
            if (!isset($class_slot[$cid][$slot])) $class_slot[$cid][$slot] = 0;
            $class_slot[$cid][$slot] += 1;
            if ($class_slot[$cid][$slot] > 1) $conflicts++;

            // venue-slot conflict
            if (!isset($venue_slot[$vid][$slot])) $venue_slot[$vid][$slot] = 0;
            $venue_slot[$vid][$slot] += 1;
            if ($venue_slot[$vid][$slot] > 1) $conflicts++;

            // lecturer-slot conflict (if lecturer assigned)
            if ($lid) {
                if (!isset($lect_slot[$lid][$slot])) $lect_slot[$lid][$slot] = 0;
                $lect_slot[$lid][$slot] += 1;
                if ($lect_slot[$lid][$slot] > 1) $conflicts++;
            }

            // capacity
            $need = isset($classSize[$cid]) ? $classSize[$cid] : 0;
            $cap = isset($venueCaps[$vid]) ? $venueCaps[$vid] : 0;
            if ($cap < $need) $capacity_miss++;

            // counted hours per gene as 1 (you can adapt to actual module hours split)
            if ($lid) {
                if (!isset($lect_hours[$lid])) $lect_hours[$lid] = 0;
                $lect_hours[$lid] += 1;
            }
        }

        // lecturer overload penalty
        $lect_over = 0;
        foreach ($lect_hours as $lid => $hours) {
            $maxh = isset($lectMax[$lid]) ? $lectMax[$lid] : 9999;
            if ($hours > $maxh) $lect_over += ($hours - $maxh);
        }

        // Base score big constant
        $score = 10000;
        $score -= $P_CONFLICT * $conflicts;
        $score -= $P_CAPACITY * $capacity_miss;
        $score -= $P_LECT_OVERLOAD * $lect_over;

        return $score;
    }

    // Tournament selection: return index of chosen parent
    function tournament($pop_scores, $k) {
        $n = count($pop_scores);
        $best = null; $bestIdx = null;
        for ($i=0;$i<$k;$i++) {
            $idx = random_int(0, $n-1);
            if ($best === null || $pop_scores[$idx] > $best) { $best = $pop_scores[$idx]; $bestIdx = $idx; }
        }
        return $bestIdx;
    }

    // Crossover - one-point crossover of assignment array
    function crossover($parentA, $parentB) {
        $n = count($parentA);
        if ($n < 2) return [$parentA, $parentB];
        $pt = random_int(1, $n-1);
        $child1 = array_merge(array_slice($parentA, 0, $pt), array_slice($parentB, $pt));
        $child2 = array_merge(array_slice($parentB, 0, $pt), array_slice($parentA, $pt));
        return [$child1, $child2];
    }

    // Mutation: change slot or venue or lecturer randomly for a gene
    function mutate(&$ind, $genes, $slots, $venues, $MUTATION_RATE) {
        $slotIds = array_column($slots, 'slot_id');
        $venueIds = array_column($venues, 'venue_id');
        $n = count($ind);
        for ($i=0;$i<$n;$i++) {
            if (mt_rand() / mt_getrandmax() < $MUTATION_RATE) {
                // choose mutation type
                $t = random_int(0,2);
                if ($t === 0) {
                    // change slot
                    $ind[$i]['slot_id'] = $slotIds[random_int(0, count($slotIds)-1)];
                } elseif ($t === 1) {
                    // change venue
                    $ind[$i]['venue_id'] = $venueIds[random_int(0, count($venueIds)-1)];
                } else {
                    // change lecturer only if gene has lecturer defined originally? We allow reassign
                    $ind[$i]['lecturer_id'] = $genes[$i]['lecturer_id'] ? $genes[$i]['lecturer_id'] : $genes[$i]['lecturer_id'];
                    // (we keep lecturer as is, or you can implement lecturer shuffling if desired)
                }
            }
        }
    }

    // Initialize population
    $population = [];
    for ($i=0;$i<$POP_SIZE;$i++) $population[] = create_individual($genes, $slots, $venues);

    // Evaluate initial fitness
    $scores = [];
    foreach ($population as $ind) $scores[] = compute_fitness($ind, $genes, $classSize, $venueCaps, $lectMax, $P_CONFLICT, $P_CAPACITY, $P_LECT_OVERLOAD);

    // GA main loop
    for ($gen=0;$gen<$GENERATIONS;$gen++) {
        // sort population by score desc (keep indices)
        $idxs = array_keys($scores);
        usort($idxs, function($a,$b) use ($scores){ return $scores[$b] <=> $scores[$a]; });

        // keep elite
        $newpop = [];
        for ($e=0;$e<$ELITISM;$e++) $newpop[] = $population[$idxs[$e]];

        // generate remainder
        while (count($newpop) < $POP_SIZE) {
            // selection
            $p1 = tournament($scores, $TOURNAMENT);
            $p2 = tournament($scores, $TOURNAMENT);
            $parentA = $population[$p1];
            $parentB = $population[$p2];

            // crossover?
            if (mt_rand()/mt_getrandmax() < $CROSSOVER_RATE) {
                list($child1, $child2) = crossover($parentA, $parentB);
            } else {
                $child1 = $parentA;
                $child2 = $parentB;
            }

            // mutation
            mutate($child1, $genes, $slots, $venues, $MUTATION_RATE);
            mutate($child2, $genes, $slots, $venues, $MUTATION_RATE);

            $newpop[] = $child1;
            if (count($newpop) < $POP_SIZE) $newpop[] = $child2;
        }

        // replace population
        $population = $newpop;
        // recompute scores
        $scores = [];
        foreach ($population as $ind) $scores[] = compute_fitness($ind, $genes, $classSize, $venueCaps, $lectMax, $P_CONFLICT, $P_CAPACITY, $P_LECT_OVERLOAD);

        // logging best of generation
        $bestScore = max($scores);
        $avgScore = array_sum($scores)/count($scores);
        if (($gen % 10) === 0 || $gen === $GENERATIONS-1) {
            logmsg("Gen {$gen}: best=" . round($bestScore,2) . " avg=" . round($avgScore,2));
        }
    }

    // Pick best individual
    $bestIdx = array_keys($scores, max($scores))[0];
    $bestInd = $population[$bestIdx];
    $bestScore = $scores[$bestIdx];
    logmsg("GA finished. Best score={$bestScore}");

    // Store best timetable to DB (truncate then insert)
    $mysqli->query("TRUNCATE TABLE timetable");

    $ins = $mysqli->prepare("INSERT INTO timetable (class_id,module_id,lecturer_id,venue_id,slot_id) VALUES (?,?,?,?,?)");
    if (!$ins) {
        logmsg("Prepare insert failed: " . $mysqli->error);
        goto done_gen;
    }

    $inserted = 0;
    foreach ($bestInd as $i => $assign) {
        $g = $genes[$i];
        $class_id = (int)$g['class_id'];
        $module_id = (int)$g['module_id'];
        $lecturer_id = (int)$assign['lecturer_id'];
        $venue_id = (int)$assign['venue_id'];
        $slot_id = (int)$assign['slot_id'];

        // ensure lecturer_id is valid - if zero, attempt to read from modules
        if (!$lecturer_id) {
            $lr = $mysqli->query("SELECT lecturer_id FROM modules WHERE module_id=" . $module_id)->fetch_assoc();
            $lecturer_id = $lr ? (int)$lr['lecturer_id'] : 0;
        }
        // if still 0, skip to avoid FK error
        if (!$lecturer_id) { logmsg("Skipping gene {$i} due to missing lecturer for module {$module_id}"); continue; }

        $ins->bind_param('iiiii', $class_id, $module_id, $lecturer_id, $venue_id, $slot_id);
        if ($ins->execute()) { $inserted++; }
        else { logmsg("Insert failed: " . $ins->error); }
    }
    $ins->close();
    logmsg("Inserted {$inserted} timetable entries.");

    done_gen:
    // done
    ;
}

?>

<h2>Generate Timetable</h2>
<div class="card shadow-sm form-card mb-3">
  <div class="card-body">
    <p>The GA attempts to optimize the schedule by minimizing conflicts and respecting capacity and lecturer load. You can tune population/generation parameters in the file.</p>
    <form method="post">
      <button class="btn btn-success" name="run" value="1">Run Genetic Algorithm</button>
      <a class="btn btn-outline-secondary" href="timetable.php">View Timetable</a>
    </form>
  </div>
</div>

<?php if (!empty($log)): ?>
  <div class="card shadow-sm mb-3">
    <div class="card-body">
      <h5 class="card-title">GA Log</h5>
      <pre class="mb-0"><?php foreach ($log as $ln) echo htmlspecialchars($ln) . "\n"; ?></pre>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . "/../includes/footer.php"; ?>
