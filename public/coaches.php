<?php
require_once __DIR__ . '/../config/database.php';
$pageTitle = 'Coaches';
$eyebrow = 'The coaches';
$heading = 'Guidance that moves you forward.';
$intro = 'Meet the active trainers currently listed by the gym. Their specializations and experience can help you find a good starting point for a conversation.';
$coach_result = $link->query("SELECT full_name, specialization, experience_years, bio FROM trainers WHERE status = 'Active' ORDER BY full_name");
$coaches = $coach_result ? $coach_result->fetch_all(MYSQLI_ASSOC) : [];
$sections = [
    ['Personal coaching', 'An administrator can assign a trainer to a member. Once assigned, the member can review the trainer’s profile and available contact details in the member dashboard.'],
    ['Areas of expertise', 'The listed specializations describe each trainer’s focus. Ask the gym team about session availability and which coach may suit your goals.'],
    ['Accountability', 'A good coaching conversation starts with your experience, schedule and goals. Your trainer can help you build a routine that is realistic to maintain.'],
];
require __DIR__ . '/marketing_detail.php';
