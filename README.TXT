==============================================
AUTOMATIC TIMETABLE GENERATOR (GENETIC ALGORITHM)
==============================================

Author: Thembinkosi Sikakane
Date: 17 October 2025
Environment: XAMPP (Apache, PHP, MySQL)
Database: timetable_db

----------------------------------------------
1. LIST OF FILES
----------------------------------------------
The following files and directories are included in this project:

/includes/
    ├── db.php                → Database connection file.
    ├── header.php            → Common page header (Bootstrap navigation, logo, links).
    ├── footer.php            → Common footer for all pages.

 /pages/
    ├── lecturers.php         → Manage lecturer records (add, view, delete).
    ├── modules.php           → Manage module records (add, view, delete).
    ├── class_modules.php     → Map classes to modules and weekly sessions.
    ├── venues.php            → Manage venue records (add, view, delete).
    ├── classes.php           → Manage class groups (add, view, delete).
    ├── slots.php             → Manage time slots (start_time and end_time).
    ├── generate.php          → Genetic Algorithm implementation for timetable generation.
    ├── timetable.php         → Displays the generated timetable and allows export (Excel, PDF, Word).

/assets/
    ├── css/                  → Custom CSS for styling.
    ├── images/               → Contains logo and optional icons.

/sql/
    ├── timetable_db.sql      → Database structure file (used to import schema into phpMyAdmin).

reset_db.php                  → Script to truncate all tables and reset the system.
index.php                     → Dashboard page linking to all sections.
landingpage.php               → Introduction and explanation of the project
README.txt                    → This file.

----------------------------------------------
2. USAGE
----------------------------------------------
1. Install XAMPP and start Apache + MySQL services.
2. Copy the project folder "timetable_web" into your XAMPP "htdocs" directory.
3. Open phpMyAdmin and import the file "sql/timetable_db.sql" to create the database structure.
4. Visit the app in your browser:
       http://localhost/timetable_web/
5. Add data in this order:
       - Lecturers
       - Modules
       - Class Groups
       - Venues
       - Slots (time intervals)
       - Class-Modules (mapping modules to classes)
6. Go to **Generate Timetable** page.
   - Click "Run Genetic Algorithm" to automatically generate the timetable.
   - View the generated timetable on **timetable.php**.
   - Optionally export to Excel (default), PDF, or Word format.
7. Use `reset_db.php` if you wish to clear all data and start afresh.

----------------------------------------------
3. IMPLEMENTATION
----------------------------------------------
The project is a **web-based automatic timetable generator** built in PHP and MySQL.
It applies a **Genetic Algorithm (GA)** to schedule modules for classes and lecturers while minimizing conflicts.

- **Database Layer:** MySQL tables store lecturers, modules, class groups, venues, time slots, and generated timetable data.
- **Frontend:** HTML5, CSS, and Bootstrap for responsive design.
- **Backend Logic:**
  - CRUD operations for all entities.
  - Genetic Algorithm (in `generate.php`) handles timetable optimization using:
      • Selection (Tournament)
      • Crossover (One-point)
      • Mutation (Random slot/venue change)
      • Fitness evaluation (conflict, capacity, lecturer load)
  - Fitness function rewards schedules without class, lecturer, or venue conflicts.
  - Final optimized timetable is inserted into the `timetable` table.
- **Timetable Display:** `timetable.php` shows a week grid by days and slots.
  Each cell displays:
      Year Level – Module Name (Class) – Venue
  Slots are unique and ordered sequentially.
- **Export:** The timetable can be exported to Excel (default), or optionally to PDF and Word.

----------------------------------------------
4. TESTING
----------------------------------------------
Testing was performed in multiple stages:

a) **Functional Testing**
   - Verified each CRUD page (Lecturers, Modules, Classes, Venues, Slots, Class-Modules) worked correctly.
   - Confirmed data validation (no null codes, proper binding in prepared statements).

b) **Timetable Generation Testing**
   - Generated multiple timetables and confirmed no slot duplication.
   - Ensured one module per slot per day.
   - Verified lecturer workloads do not exceed max hours.
   - Tested venue capacities against class sizes.

c) **System Testing**
   - Full end-to-end test from data entry to timetable export.
   - Verified exports (Excel, PDF, Word) worked without data loss.

All tests passed successfully.

----------------------------------------------
5. BUGS
----------------------------------------------
NONE

----------------------------------------------
END OF README
----------------------------------------------
