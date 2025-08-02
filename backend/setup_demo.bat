@echo off
echo Setting up BeyondTrailTales backend...
echo.

echo Running database migrations...
php database\migrate.php
if %errorlevel% neq 0 (
    echo Migration failed!
    exit /b %errorlevel%
)

echo.
echo Creating demo user...
php database\seeds\demo_user.php
if %errorlevel% neq 0 (
    echo Demo user creation failed!
    exit /b %errorlevel%
)

echo.
echo Setup complete!
pause