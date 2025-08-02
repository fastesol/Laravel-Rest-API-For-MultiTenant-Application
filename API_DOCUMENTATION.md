# Multi-Tenant User Assignment API Documentation

This document describes the three new API endpoints for managing users in a multi-tenant system where users can be added to multiple tenants.

## Authentication & Authorization

All endpoints require:
- Authentication via Sanctum token
- User must have `create_user` permission or be an Owner
- Valid `X-Tenant-ID` header for tenant context

## API Endpoints

### 1. Check User by Email

**Endpoint:** `POST /api/users/check-email`

**Purpose:** Check if a user with the given email address already exists in the system.

**Request Body:**
```json
{
    "email": "user@example.com"
}
```

**Response:**
```json
{
    "success": true,
    "data": {
        "exists": true,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "user@example.com"
        }
    }
}
```

**If user doesn't exist:**
```json
{
    "success": true,
    "data": {
        "exists": false,
        "user": null
    }
}
```

### 2. Add Existing User to Tenant

**Endpoint:** `POST /api/users/add-existing`

**Purpose:** Add an existing user to the current tenant with specified roles.

**Request Body:**
```json
{
    "email": "user@example.com",
    "roles": ["Manager", "Editor"]
}
```

**Response:**
```json
{
    "success": true,
    "message": "User added to tenant successfully. A password reset email has been sent to the user.",
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com",
        "roles": [...]
    }
}
```

**Error Responses:**
- `400` - User is already a member of this tenant
- `400` - Cannot assign owner role (if an owner already exists)
- `422` - Validation errors

### 3. Create New User for Tenant

**Endpoint:** `POST /api/users/create-for-tenant`

**Purpose:** Create a new user and add them to the current tenant with specified roles.

**Request Body:**
```json
{
    "name": "Jane Smith",
    "email": "jane@example.com",
    "roles": ["Editor"]
}
```

**Response:**
```json
{
    "success": true,
    "message": "User created and added to tenant successfully. A password reset email has been sent to the user.",
    "data": {
        "id": 2,
        "name": "Jane Smith",
        "email": "jane@example.com",
        "roles": [...]
    }
}
```

**Error Responses:**
- `400` - Cannot assign owner role (if an owner already exists)
- `422` - Validation errors (email already exists, etc.)

## Workflow

### Scenario 1: User Already Exists
1. Call `POST /api/users/check-email` with the email
2. If `exists: true`, call `POST /api/users/add-existing` with email and roles
3. User receives email to set their password

### Scenario 2: New User
1. Call `POST /api/users/check-email` with the email
2. If `exists: false`, call `POST /api/users/create-for-tenant` with name, email, and roles
3. User receives email to set their password

## Email Notifications

Both `add-existing` and `create-for-tenant` endpoints send a `SetInitialPasswordNotification` email to the user containing:
- Organization name (tenant name)
- Password reset link
- Expiration information

The email uses the standard Laravel password reset mechanism but with a custom message indicating they've been added to a new organization.

## Role Validation

- All roles must exist in the current tenant
- Only one user can have the "Owner" role per tenant
- Attempting to assign an owner role when one already exists will return a 400 error

## Security Considerations

- Users are created with a temporary random password
- Password reset tokens expire according to Laravel's configuration
- All operations are wrapped in database transactions
- Proper authorization checks are performed before any operations 