<?php
if (!isset($pageTitle)) {
  $pageTitle = "Automatic Timetable Generator";
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <!-- Bootstrap via CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/timetable_web/assets/style.css">
</head>

<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container">
      <a class="navbar-brand" href="/timetable_web/index.php">
        <img src="/timetable_web/assets/ukznlogo.png" alt="Logo" height="40">
      </a>


      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsExample">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarsExample">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/lecturers.php">Lecturers</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/modules.php">Modules</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/classes.php">Classes</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/venues.php">Venues</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/slots.php">Slots</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/class_modules.php">Class-Modules</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/generate.php">Generate</a></li>
          <li class="nav-item"><a class="nav-link" href="/timetable_web/pages/timetable.php">Timetable</a></li>
        </ul>
      </div>
    </div>
  </nav>
  <main class="container py-4">