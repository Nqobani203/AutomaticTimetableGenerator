<?php
// /exports/export_timetable.php
require __DIR__ . "/../includes/db.php";

$type = $_POST['type'] ?? 'excel';

// Fetch timetable data
$days = ['Mon','Tue','Wed','Thu','Fri'];
$q = "
SELECT s.day, s.time_start, s.time_end,
       m.name AS module_name, c.name AS class_name, c.year_level, v.name AS venue_name
FROM timetable t
JOIN slots s ON s.slot_id = t.slot_id
JOIN modules m ON m.module_id = t.module_id
JOIN class_groups c ON c.class_id = t.class_id
JOIN venues v ON v.venue_id = t.venue_id
ORDER BY FIELD(s.day,'Mon','Tue','Wed','Thu','Fri'), s.time_start
";
$res = $mysqli->query($q);

// Build data structure
$data = [];
while ($r = $res->fetch_assoc()) {
    $slot = $r['time_start'] . "-" . $r['time_end'];
    $day = $r['day'];
    $data[$slot][$day] = "Y" . $r['year_level'] . " - " . $r['module_name'] . " (" . $r['class_name'] . ") - " . $r['venue_name'];
}

// Determine export type
switch ($type) {
  case 'excel':
      header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
      header("Content-Disposition: attachment; filename=\"Timetable.xlsx\"");
      echo "<?xml version=\"1.0\"?>\n";
      echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\">";
      echo "<Worksheet ss:Name=\"Timetable\"><Table>";
      echo "<Row><Cell><Data ss:Type=\"String\">Slot</Data></Cell><Cell><Data ss:Type=\"String\">Time</Data></Cell>";
      foreach ($days as $d) echo "<Cell><Data ss:Type=\"String\">$d</Data></Cell>";
      echo "</Row>";
      $slotNo = 1;
      foreach ($data as $slot => $row) {
          [$start, $end] = explode('-', $slot);
          echo "<Row><Cell><Data ss:Type=\"Number\">$slotNo</Data></Cell>";
          echo "<Cell><Data ss:Type=\"String\">" . substr($start,0,5) . " - " . substr($end,0,5) . "</Data></Cell>";
          foreach ($days as $d) {
              $val = htmlspecialchars($row[$d] ?? "—");
              echo "<Cell><Data ss:Type=\"String\">$val</Data></Cell>";
          }
          echo "</Row>";
          $slotNo++;
      }
      echo "</Table></Worksheet></Workbook>";
      exit;
      break;

  case 'word':
      header("Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document");
      header("Content-Disposition: attachment; filename=\"timetable.docx\"");
      echo "<html><body><table border='1' cellspacing='0' cellpadding='5'>";
      echo "<tr><th>Slot</th><th>Time</th>";
      foreach ($days as $d) echo "<th>$d</th>";
      echo "</tr>";
      $slotNo = 1;
      foreach ($data as $slot => $row) {
          [$start, $end] = explode('-', $slot);
          echo "<tr><td>$slotNo</td><td>" . substr($start,0,5) . " - " . substr($end,0,5) . "</td>";
          foreach ($days as $d) {
              $val = htmlspecialchars($row[$d] ?? "—");
              echo "<td>$val</td>";
          }
          echo "</tr>";
          $slotNo++;
      }
      echo "</table></body></html>";
      exit;
      break;

  case 'pdf':
      require_once __DIR__ . "/../includes/tcpdf_min/tcpdf.php"; // Place TCPDF library here manually
      $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
      $pdf->AddPage();
      $html = "<h2>Weekly Timetable</h2><table border='1' cellpadding='4'><tr><th>Slot</th><th>Time</th>";
      foreach ($days as $d) $html .= "<th>$d</th>";
      $html .= "</tr>";
      $slotNo = 1;
      foreach ($data as $slot => $row) {
          [$start, $end] = explode('-', $slot);
          $html .= "<tr><td>$slotNo</td><td>" . substr($start,0,5) . " - " . substr($end,0,5) . "</td>";
          foreach ($days as $d) {
              $val = htmlspecialchars($row[$d] ?? "—");
              $html .= "<td>$val</td>";
          }
          $html .= "</tr>";
          $slotNo++;
      }
      $html .= "</table>";
      $pdf->writeHTML($html, true, false, true, false, '');
      $pdf->Output("timetable.pdf", "D");
      exit;
      break;

  default:
      die("Invalid export type");
}
?>
