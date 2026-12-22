<!DOCTYPE html>
<html>

<head>
    <title>Student Assigned Notification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
        }

        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border: 1px solid #eaeaea;
            border-radius: 8px;
            overflow: hidden;
        }

        .email-header {
            background-color: #f7c600;
            padding: 20px;
            text-align: center;
            color: #ffffff;
            font-size: 24px;
        }

        .email-body {
            padding: 20px;
            color: #333333;
        }

        .email-body p {
            margin: 10px 0;
            line-height: 1.6;
        }

        .email-footer {
            background-color: #f7c600;
            padding: 10px;
            text-align: center;
            color: #ffffff;
            font-size: 14px;
        }

        a {
            color: #f7c600;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="email-container">
        <div class="email-header">
            Team Member Assignment
        </div>
        <div class="email-body">
            <p>Hi {{ $studentName }},</p>
            <p>You have been assigned to a team member, <strong>{{ $teamMemberName }}</strong>.</p>
            <p>Feel free to contact your team member for further guidance and support.</p>
            <p>Best regards,</p>
            <p><strong>Your Team</strong></p>
        </div>
        <div class="email-footer">
            &copy; {{ date('Y') }} Your Company. All rights reserved.
        </div>
    </div>
</body>

</html>
