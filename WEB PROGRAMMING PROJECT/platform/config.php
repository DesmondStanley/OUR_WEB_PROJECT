<?php
/**
 * config.php - shared settings. Every page includes this file first.
 */

// ====== EDIT THESE DETAILS (used in the footer) ======
const ORG_NAME   = 'Django Girls Sierra Leone';   // your selected organisation
const FIRST_NAME = 'Your First Name';
const LAST_NAME  = 'Your Last Name';
const PROGRAM    = 'Your Program';                // e.g. BSc Computer Science
const SEMESTER   = 'Semester 5';
const STUDENT_ID = 'Your ID';
const YEAR       = '2026';
// =====================================================

// ====== DEMO DATA (created once, when the database is first set up) ======
const DEMO_DATA      = true;              // set to false to start with an empty system
const ADMIN_EMAIL    = 'admin@example.com';
const ADMIN_PASSWORD = 'ChangeMe@2026';   // CHANGE THIS before putting the site online
// =========================================================================

const DB_FILE         = __DIR__ . '/database.sqlite';
const UPLOAD_DIR      = __DIR__ . '/uploads';
const MAX_AVATAR_SIZE = 2 * 1024 * 1024;  // 2 MB
const SESSION_TIMEOUT = 60 * 60;          // log out after 1 hour of inactivity

/** Topics used for member interests, events and resources (drives personalisation). */
const TOPICS = ['Python', 'Django', 'HTML & CSS', 'JavaScript', 'Databases', 'Git & GitHub', 'UI/UX Design', 'Career'];
const EVENT_TYPES     = ['Workshop', 'Training', 'Meetup', 'Event'];
const RESOURCE_TYPES  = ['Tutorial', 'Guide', 'Reference', 'Project'];
const LEVELS          = ['Beginner', 'Intermediate', 'Advanced'];
const FORUM_CATEGORIES = ['General', 'Help', 'Showcase', 'Careers'];

date_default_timezone_set('Africa/Freetown');

require __DIR__ . '/includes/database.php';
require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/ui.php';

start_secure_session();
