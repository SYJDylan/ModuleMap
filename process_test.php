<?php
session_start();
require_once __DIR__ . '/db.php';

$is_guest = isset($_SESSION['guest']) && !isset($_SESSION['user_id']);

if (!$is_guest && !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$attempt_id = (int)$_POST['attempt_id'];
$action     = $_POST['action'];
$type       = $_POST['type'];

if ($action === 'save' || $action === 'submit') {

    foreach ($_POST as $key => $value) {

        if (strpos($key, 'q') !== 0) continue;

        $question_number = (int)substr($key, 1);

        if ($is_guest) {

            $pdo->prepare(
                "DELETE FROM guest_answer WHERE guest_att_id = ? AND quiz_question = ?"
            )->execute([$attempt_id, $question_number]);

            if (is_array($value)) {
                $stmt = $pdo->prepare(
                    "INSERT INTO guest_answer (guest_att_id, quiz_question, quiz_answer) VALUES (?, ?, ?)"
                );
                foreach ($value as $answer) {
                    $stmt->execute([$attempt_id, $question_number, $answer]);
                }
            } else {
                $pdo->prepare(
                    "INSERT INTO guest_answer (guest_att_id, quiz_question, quiz_answer) VALUES (?, ?, ?)"
                )->execute([$attempt_id, $question_number, $value]);
            }

        } else {

            $pdo->prepare(
                "DELETE FROM quiz_answer WHERE attempt_id = ? AND quiz_question = ?"
            )->execute([$attempt_id, $question_number]);

            if (is_array($value)) {
                $stmt = $pdo->prepare(
                    "INSERT INTO quiz_answer (attempt_id, quiz_question, quiz_answer) VALUES (?, ?, ?)"
                );
                foreach ($value as $answer) {
                    $stmt->execute([$attempt_id, $question_number, $answer]);
                }
            } else {
                $pdo->prepare(
                    "INSERT INTO quiz_answer (attempt_id, quiz_question, quiz_answer) VALUES (?, ?, ?)"
                )->execute([$attempt_id, $question_number, $value]);
            }
        }
    }
}

if ($action === 'save') {
    echo "<script>alert('Progress saved!'); window.location.href='test.php';</script>";
    exit;
}

if ($action === 'submit') {

    $total_questions = ($type === 'quick') ? 45 : 91;
    $answered = 0;

    foreach ($_POST as $key => $value) {
        if (strpos($key, 'q') !== 0) continue;
        if (is_array($value)) {
            if (count($value) > 0) $answered++;
        } else {
            if (trim($value) !== '') $answered++;
        }
    }

    if ($answered !== $total_questions) {
        echo "<script>alert('Please answer all questions before submitting!'); history.back();</script>";
        exit;
    }

    if ($is_guest) {

        $pdo->prepare(
            "UPDATE guest_attempt SET completed_indicator = 1, attempt_time = NOW() WHERE guest_att_id = ?"
        )->execute([$attempt_id]);

        $_SESSION['guest_att_id'] = $attempt_id;

        unset($_SESSION['guest_att_id_' . $type]);

        echo "<script>alert('Test submitted!'); window.location.href='result.php?guest_att_id=$attempt_id';</script>";

    } else {

        $pdo->prepare(
            "UPDATE quiz_attempt SET completed_indicator = 1, attempt_time = NOW() WHERE attempt_id = ?"
        )->execute([$attempt_id]);

        echo "<script>alert('Test submitted!'); window.location.href='result.php?attempt_id=$attempt_id';</script>";
    }

    exit;
}