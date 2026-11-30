<?php
declare(strict_types=1);
require_once __DIR__.'/forum-data.php';
if (!isset($accountRole) || !in_array($accountRole, ['learner', 'teacher'], true)) {
    http_response_code(404);
    exit;
}
$isLearner = $accountRole === 'learner';
$operatorRole = $isLearner ? 'teacher' : 'admin';
$user = require_role($operatorRole);
$route = $operatorRole.'/'.$accountRole.'s.php';
$error = '';
if (is_post()) {
    csrf_check();
    $id = post_int('id');
    $action = post_str('action');
    try {
        transaction(function () use ($id, $action, $isLearner, $accountRole) {
            if ($action !== 'create' && !db_one('SELECT id FROM users WHERE id=? AND user_type=? FOR UPDATE', 'is', [$id, $accountRole])) {
                throw new DomainException('This account is unavailable.');
            }
            $password = $_POST['password'] ?? '';
            if (in_array($action, ['create', 'reset'], true) && (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0)))) {
                throw new DomainException('Use a password of 8 to 72 bytes.');
            }
            if ($action === 'reset') {
                db_exec('UPDATE users SET password_hash=? WHERE id=?', 'si', [password_hash($password, PASSWORD_BCRYPT), $id]); return;
            }
            if ($action === 'deactivate' || $action === 'activate') {
                db_exec('UPDATE users SET is_active=? WHERE id=?', 'ii', [(int)($action === 'activate'), $id]); return;
            }
            if (!in_array($action, ['create', 'edit'], true)) { throw new DomainException('Unknown account action.'); }
            $name = text_input('full_name', 120); $username = text_input('username', 64);
            $grade = $isLearner?post_int('grade'):null;
            if (!valid_text($name, 120) || !valid_text($username, 64) ||
                ($isLearner && (!preg_match('/^[0-9]{12}$/D', $username) || !in_array($grade, GRADE_LEVELS, true)))) {
                throw new DomainException('Enter a name and valid username. Learners need a 12-digit LRN and a grade from 7 to 12.');
            }
            $tags = $_POST['subjects'] ?? [];
            if (!$isLearner && (!is_array($tags) || !$tags || count(array_filter($tags, fn($t) => !in_array($t, SUBJECT_TAGS, true))) > 0)) {
                throw new DomainException('Select one or more valid subject assignments.');
            }
            $lrn = $isLearner?$username:null;
            if ($action === 'create') {
                db_exec('INSERT INTO users (full_name,username,lrn,grade_level,user_type,password_hash) VALUES (?,?,?,?,?,?)',
                    'sssiss', [$name, $username, $lrn, $grade, $accountRole, password_hash($password, PASSWORD_BCRYPT)]);
                $id = db()->insert_id;
            } else {
                db_exec('UPDATE users SET full_name=?,username=?,lrn=?,grade_level=? WHERE id=?', 'sssii', [$name, $username, $lrn, $grade, $id]);
            }
            if (!$isLearner) {
                db_exec('DELETE FROM teacher_subjects WHERE teacher_id=?', 'i', [$id]);
                foreach (array_unique($tags) as $tag) { db_exec('INSERT INTO teacher_subjects (teacher_id,subject_tag) VALUES (?,?)', 'is', [$id, $tag]); }
            }
        });
        flash('Account updated.');
        redirect(url($route));
    } catch (DomainException $failure) {
        $error = $failure->getMessage();
    } catch (mysqli_sql_exception $failure) {
        if ($failure->getCode() !== 1062) {
            throw $failure;
        }
        $error = 'That username or LRN is already in use.';
    }
}
$rows = db_all('SELECT id,username,full_name,grade_level,is_active FROM users WHERE user_type=? ORDER BY full_name', 's', [$accountRole]);
array_unshift($rows, null);
$title = ucfirst($accountRole).' accounts';
$activePage = $route;
$stylesheet = 'staff';
require __DIR__.'/header.php';

// Prepare the existing subject selections for each account form.
$subjectsByAccount = [];
foreach ($rows as $row) {
    if ($row && !$isLearner) {
        $subjectsByAccount[$row['id']] = array_column(
            db_all('SELECT subject_tag FROM teacher_subjects WHERE teacher_id=?', 'i', [$row['id']]),
            'subject_tag'
        );
    }
}

require __DIR__ . '/views/account-admin.php';
require __DIR__ . '/footer.php';
