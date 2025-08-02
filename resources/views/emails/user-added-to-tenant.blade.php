<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Welcome to {{ $tenantName }}</title>
</head>
<body>
    <h2>Welcome to {{ $tenantName }}!</h2>
    
    <p>Hello {{ $user->name }},</p>
    
    <p>You have been added to <strong>{{ $tenantName }}</strong> with the following roles:</p>
    
    <ul>
        @foreach($roleNames as $roleName)
            <li>{{ $roleName }}</li>
        @endforeach
    </ul>
    
    <p>You can now access the system and start using your assigned permissions.</p>
    
    <p>Best regards,<br>
    The {{ $tenantName }} Team</p>
</body>
</html> 