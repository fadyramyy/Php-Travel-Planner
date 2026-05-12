# Authentication and Authorization Unit Testing

This project includes PHPUnit tests for the authentication and authorization requirement.

## What was tested?

### Authentication tests
The authentication tests check that:
- passwords are hashed before storage,
- hashed passwords can be verified correctly,
- wrong passwords are rejected,
- a user can be inserted with a hashed password,
- login logic succeeds with the correct password,
- login logic fails with an incorrect password.

### Authorization tests
The authorization tests check that:
- the session stores the logged-in user,
- a normal member is not treated as an admin,
- an admin role is recognized correctly,
- admins can manage/access any trip,
- trip member roles are detected,
- editors can manage trips,
- normal members cannot manage trips,
- non-trip members have no trip access role.

## How to run the tests on Windows/XAMPP

1. Add PHP to Windows PATH:
   - Search for: `Edit the system environment variables`
   - Click `Environment Variables`
   - Under System Variables, edit `Path`
   - Add: `C:\xampp\php`
   - Click OK.

2. Install Composer from:
   - https://getcomposer.org/Composer-Setup.exe

3. Open the project folder in VS Code:
   - `C:\xampp\htdocs\debugged_trips`

4. Open VS Code Terminal and install PHPUnit:
   - `composer install`

   If composer install does not work, run:
   - `composer require --dev phpunit/phpunit`

5. Make sure XAMPP is running:
   - Apache: Start
   - MySQL: Start

6. Make sure the database exists in phpMyAdmin:
   - database name: `debugged_trips`
   - import `database.sql` if needed.

7. Run the tests:
   - `vendor\bin\phpunit`

   or:
   - `.\vendor\bin\phpunit`

## Expected result

The terminal should show all tests passing, for example:

`OK (11 tests, 20 assertions)`

The exact number may change if more tests are added later.

## Screenshot for report

Take a screenshot of the terminal after running PHPUnit successfully and place it under:

`Complexity & Testing`

Suggested caption:

`Authentication and Authorization Unit Test Results`
