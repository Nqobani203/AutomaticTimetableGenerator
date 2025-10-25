<?php
// exports/export_timetable.php
require __DIR__ . "/../includes/db.php";

// pick export type (default excel)
$type = isset($_POST['type']) ? strtolower(trim($_POST['type'])) : 'excel';
if (!in_array($type, ['excel','pdf','word'])) $type = 'excel';

$days = ['Mon','Tue','Wed','Thu','Fri'];

// fetch unique time ranges (one row per unique time_start/time_end)
$timeRanges = $mysqli->query("
    SELECT DISTINCT time_start, time_end
    FROM slots
    ORDER BY time_start ASC, time_end ASC
")->fetch_all(MYSQLI_ASSOC);

// fetch timetable entries JOINed
$q = "
SELECT s.time_start, s.time_end, s.day,
       m.name AS module_name, c.name AS class_name, v.name AS venue_name, c.year_level
FROM timetable t
JOIN slots s ON s.slot_id = t.slot_id
JOIN modules m ON m.module_id = t.module_id
JOIN class_groups c ON c.class_id = t.class_id
JOIN venues v ON v.venue_id = t.venue_id
ORDER BY FIELD(s.day,'Mon','Tue','Wed','Thu','Fri'), s.time_start
";
$res = $mysqli->query($q);
$timetable = [];
while ($r = $res->fetch_assoc()) {
    $day = $r['day'];
    $ts = $r['time_start'];
    // keep first if duplicates; could store multiple if needed
    if (!isset($timetable[$day][$ts])) $timetable[$day][$ts] = $r;
}

// Build rows: header + for each time range a row
$rows = [];
$header = array_merge(['Slot','Time'], $days);
$rows[] = $header;

$slotNumber = 1;
foreach ($timeRanges as $tr) {
    $ts = $tr['time_start'];
    $te = $tr['time_end'];
    $timeLabel = substr($ts,0,5) . " - " . substr($te,0,5);

    $row = [];
    $row[] = (string)$slotNumber++;
    $row[] = $timeLabel;

    foreach ($days as $d) {
        if (!empty($timetable[$d][$ts])) {
            $e = $timetable[$d][$ts];
            $cell = "Y{$e['year_level']} - {$e['module_name']} ({$e['class_name']}) - {$e['venue_name']}";
            $row[] = $cell;
        } else {
            $row[] = "";
        }
    }

    $rows[] = $row;
}

// Export handlers
if ($type === 'excel') {
    // Simple CSV-style Excel (works in Excel)
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=Weekly_Timetable.csv");

    $out = fopen('php://output', 'w');
    foreach ($rows as $r) {
        // Excel-friendly: use UTF-8 BOM for Excel on Windows (optional)
        // fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

if ($type === 'pdf') {
    // Simple text PDF fallback
    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=Weekly_Timetable.txt"); // fallback to txt if PDF lib missing
    // Simple text output (you can replace with TCPDF/Dompdf later)
    foreach ($rows as $r) {
        echo implode(" | ", $r) . "\n";
    }
    exit;
}

if ($type === 'word') {
    header("Content-Type: application/msword");
    header("Content-Disposition: attachment; filename=Weekly_Timetable.doc");
    foreach ($rows as $r) {
        echo implode(" | ", $r) . "\n";
    }
    exit;
}
