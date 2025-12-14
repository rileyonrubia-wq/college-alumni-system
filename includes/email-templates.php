<?php
// Email templates for the College Alumni System

function getRegistrationWelcomeEmail($alumni) {
    $name = htmlspecialchars($alumni['first_name'] . ' ' . $alumni['last_name']);
    $email = htmlspecialchars($alumni['email']);

    $subject = 'Welcome to College Alumni System - Registration Successful';

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Welcome to College Alumni System</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            /* Main theme colors: primary green and dark green to match site */
            .header { background: linear-gradient(135deg, #508f5e, #377c4d); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f7faf7; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #508f5e; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Welcome to College Alumni System!</h1>
            </div>
            <div class='content'>
                <h2>Hello {$name},</h2>
                <p>Thank you for registering with the College Alumni System! Your account has been created successfully.</p>

                <p><strong>Your Account Details:</strong></p>
                <ul>
                    <li><strong>Name:</strong> {$name}</li>
                    <li><strong>Email:</strong> {$email}</li>
                    <li><strong>Student ID:</strong> " . htmlspecialchars($alumni['student_id']) . "</li>
                    <li><strong>Course:</strong> " . htmlspecialchars($alumni['course']) . "</li>
                    <li><strong>Graduation Year:</strong> " . htmlspecialchars($alumni['graduation_year']) . "</li>
                </ul>

                <p><strong>Important:</strong> Your account is currently pending admin approval. You will receive another email once your account is approved and you can start using the system.</p>

                <p>If you have any questions, please contact the system administrator.</p>

                <p>Best regards,<br>College Alumni System Team</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return ['subject' => $subject, 'html' => $html];
}

function getAccountApprovalEmail($alumni) {
    $name = htmlspecialchars($alumni['first_name'] . ' ' . $alumni['last_name']);

    $subject = 'College Alumni System - Account Approved!';

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Account Approved</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #508f5e, #377c4d); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f7faf7; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #508f5e; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎉 Account Approved!</h1>
            </div>
            <div class='content'>
                <h2>Congratulations {$name}!</h2>
                <p>Your account has been approved by the administrator. You can now access all features of the College Alumni System.</p>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='" . BASE_URL . "/auth/login.php' class='button'>Login to Your Account</a>
                </div>

                <p><strong>What you can do now:</strong></p>
                <ul>
                    <li>Update your profile information</li>
                    <li>Connect with fellow alumni</li>
                    <li>View and apply for job opportunities</li>
                    <li>Post job opportunities for others</li>
                    <li>Participate in events and announcements</li>
                </ul>

                <p>Welcome to the alumni community!</p>

                <p>Best regards,<br>College Alumni System Team</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return ['subject' => $subject, 'html' => $html];
}

function getPasswordResetEmail($email, $reset_token) {
    $reset_link = BASE_URL . "/auth/reset-password-confirm.php?token=" . urlencode($reset_token);

    $subject = 'College Alumni System - Password Reset Request';

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Password Reset</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #508f5e, #377c4d); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f7faf7; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #508f5e; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .warning { background: #fff9e6; border: 1px solid #f2e7c9; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🔐 Password Reset Request</h1>
            </div>
            <div class='content'>
                <p>Hello,</p>
                <p>You have requested to reset your password for the College Alumni System.</p>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$reset_link}' class='button'>Reset Your Password</a>
                </div>

                <p>If the button above doesn't work, you can copy and paste this link into your browser:</p>
                <p style='word-break: break-all; background: #f8f9fa; padding: 10px; border-radius: 5px;'>{$reset_link}</p>

                <div class='warning'>
                    <strong>Important:</strong> This link will expire in 1 hour for security reasons. If you didn't request this password reset, please ignore this email.
                </div>

                <p>If you have any issues, please contact the system administrator.</p>

                <p>Best regards,<br>College Alumni System Team</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return ['subject' => $subject, 'html' => $html];
}

function getJobPostNotificationEmail($job, $poster_name) {
    $job_title = htmlspecialchars($job['title']);
    $company = htmlspecialchars($job['company']);
    $location = htmlspecialchars($job['location']);
    $job_link = BASE_URL . "/alumni/view-job.php?id=" . $job['id'];

    $subject = "New Job Opportunity: {$job_title} at {$company}";

    $html = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>New Job Opportunity</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #508f5e, #377c4d); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f7faf7; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; background: #508f5e; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .job-details { background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #508f5e; }
            .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>💼 New Job Opportunity!</h1>
            </div>
            <div class='content'>
                <p>Hello Alumni,</p>
                <p>A new job opportunity has been posted on the College Alumni System.</p>

                <div class='job-details'>
                    <h3>{$job_title}</h3>
                    <p><strong>Company:</strong> {$company}</p>
                    <p><strong>Location:</strong> {$location}</p>
                    <p><strong>Posted by:</strong> {$poster_name}</p>
                    " . (!empty($job['description']) ? "<p><strong>Description:</strong> " . nl2br(htmlspecialchars(substr($job['description'], 0, 200))) . "...</p>" : "") . "
                </div>

                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$job_link}' class='button'>View Full Job Details</a>
                </div>

                <p>Don't miss out on this opportunity! Log in to the system to apply or learn more.</p>

                <p>Best regards,<br>College Alumni System Team</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply to this email.</p>
                <p>You received this email because you are a registered alumni member.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return ['subject' => $subject, 'html' => $html];
}
