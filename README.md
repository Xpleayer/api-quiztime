# API-NTL - Form Builder API

A PHP-based RESTful API for a form builder application that supports dynamic form creation, submissions, folder organization, and user management.

## Overview

This API provides a complete backend solution for building, managing, and submitting dynamic forms. It includes features for:
- User authentication and authorization
- Organization management
- Folder-based form organization
- Dynamic form template creation
- Form submissions with draft support
- Field definitions and validation
- Version control for forms
- File uploads (images, documents, signatures)
- Notification system

## Technology Stack

- **Language**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Architecture**: RESTful API
- **Authentication**: Bearer Token

## Project Structure

```
api-ntl/
├── public/               # Public web-accessible files
│   ├── api.php          # Main API entry point
│   ├── index.php        # Alternative entry point
│   ├── api-docs.html    # API documentation
│   └── admin/           # Admin tools
├── src/                 # Application source code
│   ├── bootstrap.php    # Application initialization
│   ├── routes.php       # Route definitions
│   ├── config/          # Configuration files
│   │   └── database.php # Database connection
│   ├── controllers/     # API controllers
│   │   ├── UserController.php
│   │   ├── OrganizationController.php
│   │   ├── FolderController.php
│   │   ├── FormTemplateController.php
│   │   ├── SubmissionController.php
│   │   └── ...
│   ├── helpers/         # Helper functions
│   │   ├── auth_helper.php
│   │   └── response_helper.php
│   └── middleware/      # Middleware
│       └── AuthMiddleware.php
├── database/            # Database scripts and docs
│   ├── script.sql
│   ├── script_notify.sql
│   └── api_worksheet.md
├── uploads/             # User uploaded files
│   └── submissions/
│       ├── files/
│       ├── images/
│       └── signatures/
├── logs/                # Application logs
└── routes/              # Additional route files
```

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Web server (Apache/Nginx)
- Composer (optional, if dependencies are added)

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd api-ntl
   ```

2. **Configure environment variables**
   Create a `.env` file in the root directory:
   ```env
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=formbuilder
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

3. **Set up the database**
   ```bash
   mysql -u root -p < database/script.sql
   mysql -u root -p < database/script_notify.sql
   ```

4. **Configure web server**
   - Point document root to `/public` directory
   - Enable URL rewriting
   - Configure CORS headers if needed

5. **Set permissions**
   ```bash
   chmod -R 755 uploads/
   chmod -R 755 logs/
   ```

## Database Schema

The API uses the following main tables:

- **User**: User accounts and authentication
- **Organization**: Multi-tenant organization management
- **Folder**: Hierarchical folder structure for forms
- **FolderPermission**: User permissions for folders
- **FormTemplate**: Form definitions and templates
- **FormVersion**: Version control for forms
- **FieldDefinition**: Form field specifications
- **Submission**: Form submission records
- **SubmissionData**: Submitted form data
- **NotificationEmail**: Email notification configuration

## API Endpoints

### Authentication

#### Register User
- **POST** `/register`
- **Body**: `{ "name", "email", "password" }`
- **Response**: User object and authentication token

#### Login
- **POST** `/login`
- **Body**: `{ "email", "password" }`
- **Response**: User object and authentication token

#### Logout
- **POST** `/logout`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Success message

### Users

#### Get All Users
- **GET** `/users`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: List of users

#### Get User
- **GET** `/users/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: User details

#### Create User (Admin)
- **POST** `/users`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "name", "email", "password", "role" }`
- **Response**: Created user

#### Update User
- **PUT** `/users/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: User fields to update
- **Response**: Updated user

### Organizations

#### Get Organizations
- **GET** `/organizations`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: List of organizations

#### Get Organization
- **GET** `/organizations/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Organization details with members

#### Create Organization
- **POST** `/organizations`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "name", "address", "accent_color" }`
- **Response**: Created organization

#### Update Organization
- **PUT** `/organizations/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: Organization fields to update
- **Response**: Updated organization

### Folders

#### Get Folders
- **GET** `/folders`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: List of accessible folders

#### Get Folder
- **GET** `/folders/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Folder details with parent and organization

#### Create Folder
- **POST** `/folders`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "name", "org_id", "parent_folder_id" }`
- **Response**: Created folder

#### Update Folder
- **PUT** `/folders/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: Folder fields to update
- **Response**: Updated folder

### Form Templates

#### Get Forms
- **GET** `/forms`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: List of forms in user's organization

#### Get Form
- **GET** `/forms/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Form template details

#### Create Form
- **POST** `/forms`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: `{ "title", "folder_id", "description", "concept_flag", "submission_type", "form_data" }`
- **Response**: Created form

#### Update Form
- **PUT** `/forms/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: Form fields to update
- **Response**: Updated form

#### Delete Form
- **DELETE** `/forms/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Success message

#### Publish Form
- **POST** `/forms/{id}/publish`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Published form

#### Get Form Fields
- **GET** `/forms/{id}/fields`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: List of form fields

#### Update Form Fields
- **PUT** `/forms/{id}/fields`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: Array of field definitions
- **Response**: Updated fields

### Submissions

#### Get All Submissions
- **GET** `/submissions`
- **Headers**: `Authorization: Bearer <token>`
- **Query Parameters**: `form_id` (optional) - Filter by form
- **Response**: List of submissions

#### Get Submission
- **GET** `/submissions/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Submission details with all field data

#### Create Submission
- **POST** `/submissions`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: 
  ```json
  {
    "form_id": 1,
    "submission_type": 1,
    "data": [
      { "field_id": 1, "value": "..." },
      { "field_id": 2, "value": "..." }
    ],
    "files": []
  }
  ```
- **Response**: Created submission
- **Note**: `submission_type` 0 = draft, 1 = complete

#### Update Submission
- **PUT** `/submissions/{id}`
- **Headers**: `Authorization: Bearer <token>`
- **Body**: Updated submission data
- **Response**: Updated submission

#### Export Submissions to CSV
- **GET** `/submissions/export/csv?form_id={id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: CSV file download with all submissions for the form

#### Export Submission to PDF
- **GET** `/submissions/{id}/export/pdf`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: PDF/HTML view of single submission

#### Get Image/Signature Data
- **GET** `/submissions/{id}/image/{field_id}`
- **Headers**: `Authorization: Bearer <token>`
- **Response**: Image data as base64 or file URL

#### Serve Uploaded File
- **GET** `/submissions/files/{type}/{filename}`
- **Headers**: `Authorization: Bearer <token>`
- **Parameters**: 
  - `type`: images, signatures, or files
  - `filename`: Name of the file
- **Response**: File content (images displayed inline, others as download)

## Authentication

The API uses Bearer token authentication. Include the token in the Authorization header:

```
Authorization: Bearer <your-token-here>
```

### Token Management

- Tokens are issued on successful login or registration
- Tokens should be stored securely on the client side
- Include the token in all authenticated requests
- Call the logout endpoint to revoke tokens

## Response Format

All API responses follow a consistent format:

### Success Response
```json
{
  "status": "success",
  "message": "Operation successful",
  "data": { ... }
}
```

### Error Response
```json
{
  "status": "error",
  "message": "Error description",
  "errors": { ... }
}
```

### HTTP Status Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request
- `401` - Unauthorized
- `403` - Forbidden
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

## CORS Configuration

The API is configured to accept requests from specific origins. Update the CORS headers in `public/api.php`:

```php
header('Access-Control-Allow-Origin: https://your-domain.com');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');
```

## File Uploads

The API supports file uploads for submissions:

### Supported File Types
- **Images**: JPG, PNG, GIF (stored in `uploads/submissions/images/`)
- **Documents**: PDF, DOC, DOCX (stored in `uploads/submissions/files/`)
- **Signatures**: Base64 encoded signature data (stored in `uploads/submissions/signatures/`)

### Upload Process
Files are included in the submission payload and processed during submission creation.

## Security Considerations

1. **Password Hashing**: All passwords are hashed using PHP's `password_hash()` function
2. **SQL Injection**: All database queries use prepared statements
3. **Authentication**: Token-based authentication for protected endpoints
4. **Authorization**: Role-based access control (user, admin)
5. **CORS**: Configured for specific origins
6. **Input Validation**: Server-side validation for all inputs

## Error Logging

Application errors are logged to `logs/php-errors.log`. Monitor this file for debugging and troubleshooting.

## Development

### Adding New Endpoints

1. Create or update controller in `src/controllers/`
2. Define route in `src/routes.php`
3. Update documentation

### Database Migrations

When updating the database schema:
1. Update SQL scripts in `database/`
2. Document changes in `database/api_worksheet.md`
3. Update API documentation

## Testing

Test files are available in the `public/` directory:
- `test.php` - General API tests
- `simple_test.php` - Basic endpoint tests
- `test_file_upload.php` - File upload tests
- `admin/api_test.html` - Interactive API testing interface

## Deployment

### Production Checklist

- [ ] Set secure database credentials
- [ ] Configure appropriate CORS origins
- [ ] Set up HTTPS/SSL certificate
- [ ] Configure proper file permissions
- [ ] Set up log rotation
- [ ] Enable error logging
- [ ] Disable debug mode
- [ ] Set up regular database backups
- [ ] Configure upload file size limits
- [ ] Implement rate limiting (recommended)

## Support & Contribution

For issues, questions, or contributions, please refer to the project's issue tracker or contact the development team.

## License

[Specify your license here]

## Version History

- **v1.0.0** - Initial release with core functionality
  - User authentication and management
  - Organization and folder management
  - Form template creation and management
  - Form submission with draft support
  - File upload support
  - Basic notification system

