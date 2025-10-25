-- ⚠️ WARNING: This will delete ALL data from these tables
-- but will keep the table structure intact.

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE timetable;
TRUNCATE TABLE class_modules;
TRUNCATE TABLE modules;
TRUNCATE TABLE lecturers;
TRUNCATE TABLE venues;
TRUNCATE TABLE class_groups;
TRUNCATE TABLE slots;

SET FOREIGN_KEY_CHECKS = 1;
