<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to RailSky</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #1e40af;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9fafb;
            padding: 30px;
            border: 1px solid #e5e7eb;
        }
        .credentials-box {
            background-color: #fff;
            border: 2px solid #1e40af;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .credentials-box h3 {
            margin-top: 0;
            color: #1e40af;
        }
        .credential-item {
            margin: 10px 0;
            padding: 10px;
            background-color: #f3f4f6;
            border-radius: 3px;
        }
        .credential-label {
            font-weight: bold;
            color: #6b7280;
        }
        .credential-value {
            font-family: 'Courier New', monospace;
            color: #111827;
            font-size: 14px;
        }
        .button {
            display: inline-block;
            background-color: #1e40af;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #6b7280;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Welcome to RailSky</h1>
    </div>

    <div class="content">
        <p>Hello {{ $admin_name }},</p>

        <p>Welcome to <strong>{{ $tenant_name }}</strong> on the RailSky platform!</p>

        <p>Your tenant account has been successfully created and you have been assigned as the Tenant Administrator. You can now access your personalized management portal.</p>

        <div class="credentials-box">
            <h3>🔐 Your Login Credentials</h3>

            <div class="credential-item">
                <div class="credential-label">Email:</div>
                <div class="credential-value">{{ $email }}</div>
            </div>

            <div class="credential-item">
                <div class="credential-label">Password:</div>
                <div class="credential-value">{{ $password }}</div>
            </div>

            <div class="credential-item">
                <div class="credential-label">Login URL:</div>
                <div class="credential-value">{{ $login_url }}</div>
            </div>
        </div>

        <p><strong>⚠️ Important Security Notice:</strong></p>
        <ul>
            <li>Please change your password immediately after your first login</li>
            <li>Keep your credentials secure and do not share them with anyone</li>
            <li>This is an auto-generated password - we recommend using a strong, unique password</li>
        </ul>

        <center>
            <a href="{{ $login_url }}" class="button">Login to RailSky</a>
        </center>

        <p>If you have any questions or need assistance, please don't hesitate to contact our support team.</p>

        <p>Best regards,<br>
        The RailSky Team</p>
    </div>

    <div class="footer">
        <p>This is an automated message from RailSky. Please do not reply to this email.</p>
        <p>&copy; {{ date('Y') }} RailSky. All rights reserved.</p>
    </div>
</body>
</html>
