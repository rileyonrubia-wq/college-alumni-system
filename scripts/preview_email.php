<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/email-templates.php';

// Show a snippet from each template to verify colors
$alumni = ['first_name' => 'John', 'last_name' => 'Doe', 'email' => 'john@example.com', 'student_id' => 'S123', 'course' => 'CS', 'graduation_year' => '2020'];
$reg = getRegistrationWelcomeEmail($alumni);
$acc = getAccountApprovalEmail($alumni);
$pw = getPasswordResetEmail('john@example.com', 'testtoken');
$job = getJobPostNotificationEmail(['title' => 'Dev', 'company' => 'ACME', 'location' => 'Remote', 'id' => 1, 'description' => 'Great job!'], 'Admin');

file_put_contents(__DIR__ . '/preview_registration.html', $reg['html']);
file_put_contents(__DIR__ . '/preview_approval.html', $acc['html']);
file_put_contents(__DIR__ . '/preview_reset.html', $pw['html']);
file_put_contents(__DIR__ . '/preview_job.html', $job['html']);

echo "Preview files written to scripts/preview_*.html\n";
