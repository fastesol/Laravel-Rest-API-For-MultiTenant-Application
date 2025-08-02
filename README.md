# \# Laravel-Rest-API-For-MultiTenant-Application

# 

# A robust and extensible \*\*Laravel 12\*\* REST API for multi-tenant applications.\\

# Built with \*\*PHP 8.x\*\*, \*\*MySQL\*\*, \*\*Laravel Sanctum\*\* for authentication, and \*\*Spatie Laravel Permission\*\* for tenant-aware role management.

# 

# \## 🧱 Key Feature

# 

# > \*\*Single User - Multiple Tenants Supported\*\*

# 

# A single user account can be assigned to \*\*multiple tenants\*\*, each with different roles and access levels. This enables flexible and secure collaboration across organizations.

# 

# ---

# 

# \## 🛠️ Tech Stack

# 

# \- \*\*Framework:\*\* Laravel 12

# \- \*\*Language:\*\* PHP 8.x

# \- \*\*Database:\*\* MySQL

# \- \*\*Authentication:\*\* Laravel Sanctum

# \- \*\*Authorization:\*\* Spatie Laravel Permission

# \- \*\*Sessions/Queues/Caching:\*\* Database

# \- \*\*Mailer:\*\* SMTP (e.g., Gmail)

# \- \*\*API Rate Limiting:\*\* Laravel Throttle Middleware

# 

# ---

# 

# \## 🚀 Getting Started

# 

# \### 1. Clone the Repository

# 

# ```bash

# git clone https://github.com/fastesol/Laravel-Rest-API-For-MultiTenant-Application.git

# cd Laravel-Rest-API-For-MultiTenant-Application

# ```

# 

# \### 2. Install Dependencies

# 

# ```bash

# composer install

# ```

# 

# \### 3. Environment Configuration

# 

# ```bash

# cp .env.example .env

# ```

# 

# Update required variables in `.env`:

# 

# ```env

# APP\_NAME="Laravel-Rest-API-For-MultiTenant-Application"

# DB\_DATABASE=dentist\_multi

# DB\_USERNAME=root

# DB\_PASSWORD=

# MAIL\_MAILER=smtp

# MAIL\_HOST=smtp.gmail.com

# MAIL\_PORT=587

# MAIL\_USERNAME=your-email@gmail.com

# MAIL\_PASSWORD=your-app-password

# MAIL\_ENCRYPTION=tls

# ```

# 

# \### 4. Generate Application Key

# 

# ```bash

# php artisan key:generate

# ```

# 

# \### 5. Run Migrations \& Seeders

# 

# ```bash

# php artisan migrate --seed

# ```

# 

# \### 6. Serve the Application

# 

# ```bash

# php artisan serve

# ```

# 

# ---

# 

# \## 🔐 Authentication \& Tenant Context

# 

# \- All routes under `/api` use Sanctum for token authentication.

# \- Tenant-protected routes require a header:

# 

# ```

# X-Tenant-ID: 5012

# ```

# 

# \- Ensure your frontend includes the following headers for authenticated tenant-aware requests:

# 

# ```

# Authorization: Bearer {token}

# X-Tenant-ID: {tenant\_id}

# ```

# 

# ---

# 

# \## 👷️ Roles \& Permissions

# 

# \- Roles are \*\*per tenant\*\*

# \- Permissions are \*\*global\*\*

# \- Only one `Owner` is allowed per tenant

# 

# ---

# 

# \## 📆 API Reference

# 

# \### 🔓 Public Routes

# 

# | Method | Endpoint                        | Description               |

# | ------ | ------------------------------- | ------------------------- |

# | POST   | `/api/register`                 | Register new user         |

# | POST   | `/api/login`                    | Authenticate user         |

# | POST   | `/api/forgot-password`          | Send reset email          |

# | POST   | `/api/reset-password`           | Reset password            |

# | POST   | `/api/resend-verification`      | Resend verification email |

# | GET    | `/api/email/verify/{id}/{hash}` | Verify email              |

# 

# \### 🔐 Authenticated Routes

# 

# | Method | Endpoint                | Description           |

# | ------ | ----------------------- | --------------------- |

# | GET    | `/api/users/my-profile` | View profile          |

# | PUT    | `/api/users/my-profile` | Update profile        |

# | POST   | `/api/users/logout`     | Logout                |

# | GET    | `/api/tenants`          | List all user tenants |

# | POST   | `/api/tenants`          | Create a new tenant   |

# 

# \### 🏢 Tenant-Protected Routes (Requires `X-Tenant-ID`)

# 

# | Method | Endpoint                      | Description                    |

# | ------ | ----------------------------- | ------------------------------ |

# | PUT    | `/api/tenants/{id}`           | Update tenant info             |

# | DELETE | `/api/tenants/{id}`           | Delete tenant                  |

# | GET    | `/api/roles`                  | List roles                     |

# | POST   | `/api/roles`                  | Create role                    |

# | PUT    | `/api/roles/{id}`             | Update role                    |

# | DELETE | `/api/roles/{id}`             | Delete role                    |

# | GET    | `/api/roles/permissions`      | Get all permissions            |

# | GET    | `/api/users`                  | List users in tenant           |

# | POST   | `/api/users/exists`           | Check if user exists           |

# | POST   | `/api/users/delegate`         | Add existing user to tenant    |

# | POST   | `/api/users/create-delegate`  | Create and assign new user     |

# | PUT    | `/api/users/update-role/{id}` | Update role for a tenant user  |

# | DELETE | `/api/users/revoke/{id}`      | Revoke access from tenant user |

# 

# ---

# 

# \## 📕 Sample Requests \& Responses

# 

# \### 1. Check if User Exists

# 

# \*\*POST\*\* `/api/users/exists`

# 

# ```json

# {

# &nbsp; "email": "john@example.com"

# }

# ```

# 

# \*\*Response (Exists):\*\*

# 

# ```json

# {

# &nbsp; "success": true,

# &nbsp; "data": {

# &nbsp;   "exists": true,

# &nbsp;   "user": {

# &nbsp;     "id": 1,

# &nbsp;     "name": "John Doe",

# &nbsp;     "email": "john@example.com"

# &nbsp;   }

# &nbsp; }

# }

# ```

# 

# \*\*Response (Does Not Exist):\*\*

# 

# ```json

# {

# &nbsp; "success": true,

# &nbsp; "data": {

# &nbsp;   "exists": false,

# &nbsp;   "user": null

# &nbsp; }

# }

# ```

# 

# \### 2. Add Existing User to Tenant

# 

# \*\*POST\*\* `/api/users/delegate`

# 

# ```json

# {

# &nbsp; "email": "john@example.com",

# &nbsp; "roles": \["Editor"]

# }

# ```

# 

# \*\*Response:\*\*

# 

# ```json

# {

# &nbsp; "success": true,

# &nbsp; "message": "User added to tenant successfully. A password reset email has been sent to the user.",

# &nbsp; "data": {

# &nbsp;   "id": 1,

# &nbsp;   "name": "John Doe",

# &nbsp;   "email": "john@example.com",

# &nbsp;   "roles": \["Editor"]

# &nbsp; }

# }

# ```

# 

# \### 3. Create and Assign New User

# 

# \*\*POST\*\* `/api/users/create-delegate`

# 

# ```json

# {

# &nbsp; "name": "Jane Smith",

# &nbsp; "email": "jane@example.com",

# &nbsp; "roles": \["Manager"]

# }

# ```

# 

# \*\*Response:\*\*

# 

# ```json

# {

# &nbsp; "success": true,

# &nbsp; "message": "User created and added to tenant successfully. A password reset email has been sent to the user.",

# &nbsp; "data": {

# &nbsp;   "id": 2,

# &nbsp;   "name": "Jane Smith",

# &nbsp;   "email": "jane@example.com",

# &nbsp;   "roles": \["Manager"]

# &nbsp; }

# }

# ```

# 

# ---

# 

# \## 🚫 Validation \& Error Responses

# 

# \- `400` - Cannot assign owner role (if one already exists)

# \- `400` - User already assigned to tenant

# \- `422` - Validation error (email required, invalid format, etc.)

# 

# ---

# 

# \## 🚨 Security Measures

# 

# \- Rate limiting with Laravel's throttle middleware

# \- Token-based authentication using Sanctum

# \- Role checks scoped to tenant

# \- Operations wrapped in DB transactions

# \- Passwords hashed securely

# 

# ---

# 

# \## 📄 License

# 

# MIT License. See \[LICENSE](LICENSE) for more info.

# 

# ---

# 

# \## 📡 Contact

# 

# For support or issues, please create an issue on GitHub or contact \[\[muaaz.khalid.m@gmail.com](mailto\\:muaaz.khalid.m@gmail.com)].

# 



