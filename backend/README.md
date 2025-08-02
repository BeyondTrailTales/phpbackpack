# BeyondTrailTales Backend API

## Overview

The BeyondTrailTales backend provides a RESTful API for managing hiking trips, gear, users, and related data. Built with PHP and MySQL, it follows a modular architecture designed for scalability and maintainability.

## Architecture

```
backend/
├── api/              # API endpoints
│   ├── v1/          # Version 1 endpoints
│   ├── auth.php     # Authentication endpoints
│   ├── trips.php    # Trip management
│   ├── gear.php     # Gear management
│   ├── users.php    # User management
│   └── index.php    # API router
├── config/          # Configuration files
│   ├── database.php # Database configuration
│   ├── cors.php     # CORS settings
│   └── auth.php     # Authentication config
├── core/            # Core functionality
│   ├── Database.php # Database connection
│   ├── Auth.php     # Authentication handler
│   ├── Request.php  # Request handler
│   └── Response.php # Response formatter
├── models/          # Data models
│   ├── User.php
│   ├── Trip.php
│   ├── Gear.php
│   └── PackingList.php
├── middleware/      # Middleware
│   ├── AuthMiddleware.php
│   ├── CorsMiddleware.php
│   └── RateLimitMiddleware.php
├── utils/           # Utilities
│   ├── Validator.php
│   ├── FileUpload.php
│   └── Logger.php
└── tests/           # API tests
```

## API Endpoints

### Authentication
- `POST /api/v1/auth/register` - Register new user
- `POST /api/v1/auth/login` - User login
- `POST /api/v1/auth/logout` - User logout
- `POST /api/v1/auth/refresh` - Refresh token
- `GET /api/v1/auth/verify` - Verify token

### Users
- `GET /api/v1/users/profile` - Get user profile
- `PUT /api/v1/users/profile` - Update profile
- `DELETE /api/v1/users/account` - Delete account
- `PUT /api/v1/users/password` - Change password

### Trips
- `GET /api/v1/trips` - List user's trips
- `POST /api/v1/trips` - Create new trip
- `GET /api/v1/trips/{id}` - Get trip details
- `PUT /api/v1/trips/{id}` - Update trip
- `DELETE /api/v1/trips/{id}` - Delete trip
- `POST /api/v1/trips/{id}/duplicate` - Duplicate trip

### Gear
- `GET /api/v1/gear` - List user's gear
- `POST /api/v1/gear` - Add new gear
- `PUT /api/v1/gear/{id}` - Update gear
- `DELETE /api/v1/gear/{id}` - Delete gear
- `GET /api/v1/gear/categories` - Get gear categories

### Packing Lists
- `GET /api/v1/trips/{tripId}/packing-list` - Get trip packing list
- `PUT /api/v1/trips/{tripId}/packing-list` - Update packing list
- `POST /api/v1/trips/{tripId}/packing-list/suggest` - Get AI suggestions

## Database Schema

### Users
```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Trips
```sql
CREATE TABLE trips (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    start_date DATE,
    end_date DATE,
    duration INT,
    trip_type VARCHAR(50),
    location VARCHAR(255),
    weather_conditions TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Gear
```sql
CREATE TABLE gear (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    weight DECIMAL(10,2),
    brand VARCHAR(100),
    model VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Packing Lists
```sql
CREATE TABLE packing_list_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    trip_id INT NOT NULL,
    gear_id INT,
    custom_item_name VARCHAR(255),
    category VARCHAR(100),
    weight DECIMAL(10,2),
    quantity INT DEFAULT 1,
    is_packed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (gear_id) REFERENCES gear(id) ON DELETE SET NULL
);
```

## Authentication

Uses JWT tokens for authentication:
- Access tokens expire in 1 hour
- Refresh tokens expire in 30 days
- Tokens are passed in Authorization header: `Bearer {token}`

## Security Features

1. **Password Hashing**: Using PHP's password_hash() with bcrypt
2. **SQL Injection Prevention**: Prepared statements for all queries
3. **XSS Protection**: Input sanitization and output encoding
4. **CORS**: Configurable CORS headers
5. **Rate Limiting**: API rate limiting per user
6. **Input Validation**: Comprehensive input validation
7. **HTTPS**: Enforced in production

## Development Setup

1. Configure database connection in `config/database.php`
2. Run database migrations: `php migrate.php`
3. Set up environment variables in `.env`
4. Configure XAMPP virtual host to point to `/backend/api`

## Testing

Run tests with:
```bash
php vendor/bin/phpunit tests/
```

## Error Responses

All errors follow this format:
```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human readable message",
        "details": {}
    }
}
```

## Success Responses

```json
{
    "success": true,
    "data": {},
    "meta": {
        "page": 1,
        "per_page": 20,
        "total": 100
    }
}
```