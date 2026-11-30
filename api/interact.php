<?php
declare(strict_types=1);
require __DIR__.'/../includes/interactions.php';
$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
try {
    if (!is_post()) {
        header('Allow: POST');
        throw new InteractionError('POST is required.', 405);
    }
    $user = current_user();
    if (!$user) {
        throw new InteractionError('Sign in to continue.', 401);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? null;
    interaction_csrf($token);
    $user = require_login();
    $result = change_answer($user, post_int('id'), post_str('action'));
    $status = 200;
} catch (InteractionError $error) {
    $status = $error->getCode();
    $result = ['ok' => false, 'message' => $error->getMessage()];
} catch (Throwable $error) {
    error_log('Answer interaction failed: '.$error->getMessage());
    $status = 500;
    $result = ['ok' => false, 'message' => 'Unable to save this change. Try again.'];
}
if ($json) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($result, JSON_THROW_ON_ERROR);
    exit;
}
if (!$result['ok']) {
    http_response_code($status);
    exit(e($result['message']));
}
if (post_str('return') === 'queue' && $user['user_type'] === 'teacher') {
    redirect(url('teacher/queue.php'));
}
redirect(url('question.php?id='.$result['q_id'].'#answer-'.post_int('id')));
