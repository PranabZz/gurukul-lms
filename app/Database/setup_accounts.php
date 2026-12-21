<?php
/**
 * One-time, idempotent role setup:  php app/Database/setup_accounts.php
 *
 * 1. Ensures a dedicated admin account exists (admin@lms.local). A random password is generated and
 *    printed ONCE when it is first created; only its bcrypt hash is stored.
 * 2. Converts pranab@gmail.com to role "teacher" with password teacher@123 (hashed), only on the first run
 *    that converts it, so re-running never resets a password the teacher later changed.
 * 3. Assigns every course without a teacher to that teacher. Course data, lessons and enrollments are untouched.
 */

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../bootstrap/app.php';

use App\Models\LmsCourse;
use App\Models\Users;
use Utopia\Auth\Hashes\Bcrypt;

const ADMIN_EMAIL = 'admin@lms.local';
const TEACHER_EMAIL = 'pranab@gmail.com';
const TEACHER_PASSWORD = 'teacher@123';

$hasher = new Bcrypt();

// 1. Admin first, so the system is never left without one.
$admin = Users::findOne(['email' => ADMIN_EMAIL]);
if (!$admin) {
    $password = rtrim(strtr(base64_encode(random_bytes(12)), '+/', '-_'), '=');
    Users::save(['name' => 'LMS Admin', 'email' => ADMIN_EMAIL, 'password' => $password, 'role' => 'admin', 'verified' => 1]);
    echo "Created admin: " . ADMIN_EMAIL . "\n";
    echo "Admin password (shown once, store it now): {$password}\n";
} elseif (($admin['role'] ?? '') !== 'admin') {
    Users::update(['role' => 'admin'], (int) $admin['id']);
    echo "Restored admin role on " . ADMIN_EMAIL . "\n";
} else {
    echo "Admin already present: " . ADMIN_EMAIL . "\n";
}

// 2. Teacher.
$teacher = Users::findOne(['email' => TEACHER_EMAIL]);
if (!$teacher) {
    Users::save(['name' => 'Pranab Kc', 'email' => TEACHER_EMAIL, 'password' => TEACHER_PASSWORD, 'role' => 'teacher', 'verified' => 1]);
    $teacher = Users::findOne(['email' => TEACHER_EMAIL]);
    echo "Created teacher: " . TEACHER_EMAIL . "\n";
} elseif (($teacher['role'] ?? '') !== 'teacher') {
    Users::update(['role' => 'teacher', 'password' => $hasher->hash(TEACHER_PASSWORD)], (int) $teacher['id']);
    echo "Converted " . TEACHER_EMAIL . " to teacher (password set to the agreed value).\n";
} else {
    echo "Teacher already present: " . TEACHER_EMAIL . "\n";
}
$teacherId = (int) $teacher['id'];

// 3. Unassigned courses -> teacher (no duplication, all related rows keep their course_id).
foreach (LmsCourse::select(['id', 'title', 'teacher_id'], [['teacher_id', 'IS NULL', null]], 'id ASC', 1000) as $course) {
    LmsCourse::update(['teacher_id' => $teacherId], (int) $course['id']);
    echo "Assigned course #{$course['id']} \"{$course['title']}\" to " . TEACHER_EMAIL . "\n";
}

// Verify the teacher can authenticate with the agreed password.
$check = Users::findOne(['email' => TEACHER_EMAIL]);
echo $hasher->verify(TEACHER_PASSWORD, $check['password']) ? "Verified: teacher login works.\n" : "WARNING: teacher password check failed.\n";
