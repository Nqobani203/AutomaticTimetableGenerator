<?php
// pages/timetable.php
$pageTitle = "Weekly Timetable";
require __DIR__ . "/../includes/db.php";
include __DIR__ . "/../includes/header.php";

$days = ['Mon','Tue','Wed','Thu','Fri'];

// Step 1: fetch distinct time ranges (unique slots by time)
$timeRanges = $mysqli->query("
    SELECT DISTINCT time_start, time_end
    FROM slots
    ORDER BY time_start ASC, time_end ASC
")->fetch_all(MYSQLI_ASSOC);

// Step 2: fetch all timetable entries joined with slot info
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

// Build lookup indexed by day and time_start
$timetable = [];
while ($r = $res->fetch_assoc()) {
    $day = $r['day'];
    $ts = $r['time_start'];
    if (!isset($timetable[$day][$ts])) {
        $timetable[$day][$ts] = $r;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="mb-0">Weekly Period Timetable</h2>
  <div class="d-flex gap-2">
    <button class="btn btn-success btn-sm" onclick="exportTableToExcel('timetable','timetable')">📊 Excel</button>
    <button class="btn btn-danger btn-sm" onclick="exportTableToPDF()">📄 PDF</button>
    <button class="btn btn-primary btn-sm" onclick="exportTableToWord('timetable','Timetable.doc')">📝 Word</button>
    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">🖨️ Print</button>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body table-responsive" id="timetable-container">
    <table id="timetable" class="table table-bordered align-middle text-center">
      <thead class="table-light">
        <tr>
          <th style="width:64px;">Period</th>
          <th style="width:150px;">Time</th>
          <?php foreach ($days as $d): ?>
            <th><?= htmlspecialchars($d) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php
        $slotNumber = 1;
        foreach ($timeRanges as $tr):
            $ts = $tr['time_start'];
            $te = $tr['time_end'];
            $timeLabel = substr($ts,0,5) . " - " . substr($te,0,5);
        ?>
          <tr>
            <td class="fw-bold"><?= $slotNumber++; ?></td>
            <td class="text-start"><?= htmlspecialchars($timeLabel) ?></td>

            <?php foreach ($days as $d): ?>
              <td style="min-width:200px;">
                <?php if (!empty($timetable[$d][$ts])): ?>
                  <?php $entry = $timetable[$d][$ts]; ?>
                  <div class="p-1 small text-start">
                    <strong><?= "Y" . (int)$entry['year_level'] ?> - <?= htmlspecialchars($entry['module_name']) ?></strong><br>
                    (<?= htmlspecialchars($entry['class_name']) ?>)<br>
                    <em><?= htmlspecialchars($entry['venue_name']) ?></em>
                  </div>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- EXPORT SCRIPTS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
function exportTableToExcel(tableID, filename = '') {
  let dataType = 'application/vnd.ms-excel';
  let tableSelect = document.getElementById(tableID);
  let tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
  filename = filename ? filename + '.xls' : 'Timetable.xls';
  let downloadLink = document.createElement("a");
  document.body.appendChild(downloadLink);
  downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
  downloadLink.download = filename;
  downloadLink.click();
}

function exportTableToWord(tableID, filename = '') {
  let preHtml = "<html><head><meta charset='utf-8'><title>Timetable</title></head><body>";
  let postHtml = "</body></html>";
  let tableHTML = document.getElementById(tableID).outerHTML;
  let html = preHtml + tableHTML + postHtml;
  let blob = new Blob(['\ufeff', html], { type: 'application/msword' });
  let url = 'data:application/vnd.ms-word;charset=utf-8,' + encodeURIComponent(html);
  filename = filename ? filename : 'timetable.doc';
  let downloadLink = document.createElement("a");
  document.body.appendChild(downloadLink);
  downloadLink.href = url;
  downloadLink.download = filename;
  downloadLink.click();
  document.body.removeChild(downloadLink);
}

function exportTableToPDF() {
  const element = document.getElementById('timetable-container');
  const opt = {
    margin:       0.2,
    filename:     'timetable.pdf',
    image:        { type: 'jpeg', quality: 0.98 },
    html2canvas:  { scale: 2 },
    jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' }
  };
  html2pdf().set(opt).from(element).save();
}
</script>

<?php include __DIR__ . "/../includes/footer.php"; ?>
