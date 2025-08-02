<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to {{ $tenantName }} - Set Your Password</title>
</head>
<body>
    <h2>Welcome to {{ $tenantName }}!</h2>
    
    <p>Hello {{ $user->name }},</p>
    
    <p>You have been given access to <strong>{{ $tenantName }}</strong> with the following roles:</p>
    
    <ul>
        @foreach($roleNames as $roleName)
            <li>{{ $roleName }}</li>
        @endforeach
    </ul>
    
    <p>To get started, you need to set your password. Please click the link below to create your password:</p>
    
    <p>
        <a href="{{ $passwordResetUrl }}" style="background-color: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">
            Set Your Password
        </a>
    </p>
    
    <p>If the button doesn't work, you can copy and paste this link into your browser:</p>
    <p>{{ $passwordResetUrl }}</p>
    
    <p><strong>Important:</strong> This link will expire in 60 minutes for security reasons.</p>
    
    <p>Once you've set your password, you'll be able to log in and access the system with your assigned permissions.</p>
    
    <p>If you have any questions, please contact your administrator.</p>
    
    <p>Best regards,<br>
    The {{ $tenantName }} Team</p>
</body>
</html> 