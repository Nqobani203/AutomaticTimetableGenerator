<?php $pageTitle="Dashboard"; include __DIR__.'/includes/header.php'; ?>
<section class="hero p-4 rounded-4">
  <h1 class="display-6 fw-bold">Automatic Timetable Generator</h1>
  <p class="lead">Manage lecturers, modules, classes, venues and time slots, then generate a feasible timetable.</p>
  <div class="d-flex gap-2 flex-wrap">
    <a href="pages/lecturers.php" class="btn btn-dark">Lecturers</a>
    <a href="pages/modules.php" class="btn btn-dark">Modules</a>
    <a href="pages/classes.php" class="btn btn-dark">Classes</a>
    <a href="pages/venues.php" class="btn btn-dark">Venues</a>
    <a href="pages/slots.php" class="btn btn-dark">Slots</a>
    <a href="pages/class_modules.php" class="btn btn-dark">Class-Modules</a>
    <a href="pages/generate.php" class="btn btn-success">Generate Timetable</a>
    <a href="pages/timetable.php" class="btn btn-outline-primary">View Timetable</a>
  </div>
</section>


