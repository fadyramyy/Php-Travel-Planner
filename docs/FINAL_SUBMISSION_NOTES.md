# Debugged Trips - Final Submission Notes

## Final architecture cleanup
This version keeps the same user interface, database, and feature behavior, but moves request-handling logic into real controllers.

### Model layer
The `models/` folder contains business/database logic, including:
- `User`
- `Trip`
- `Activity`
- `Expense`
- `Poll`
- `Document`
- `Notification`
- `AuditLog`
- Expense split strategy classes

### Controller layer
The `controllers/` folder now contains meaningful controllers:
- `AuthController` handles login, registration, and logout.
- `DashboardController` prepares dashboard statistics and notifications.
- `TripController` handles trip creation, deletion, member adding, role updating, and trip statistics.
- `ActivityController` handles activity creation, approval/rejection, RSVP, comments, deletion, and conflict checking.
- `ExpenseController` handles expense creation, deletion, balance calculation, and minimum settlement display.
- `PollController` handles poll creation, voting, manual closing, auto-closing expired polls, and deletion.
- `DocumentController` handles PDF upload, listing, access filtering, and deletion.
- `AdminController` handles admin user listing, role updating, and user deletion.

### View layer
The `pages/`, `auth/`, and `admin/` folders mainly display forms/tables and call controller methods. The shared header/footer are in `views/`.

## Design patterns used
1. **Singleton Pattern**: `Database` class creates one shared PDO connection using `getInstance()`.
2. **MVC Architecture**: Models, controllers, and views/pages are separated.
3. **Strategy Pattern**: Expense splitting uses `ExpenseSplitStrategy`, `EqualSplitStrategy`, and `CustomSplitStrategy`.

## Requirement coverage notes
- User authentication uses password hashing and PHP sessions.
- Role-based authorization is implemented through system roles and trip roles.
- Trips, activities, polls, expenses, documents, comments, RSVP, notifications, and audit logging are implemented.
- Advanced automated features are implemented in simplified form where appropriate, such as poll auto-close when opening the polls page and conflict checking through AJAX.
- Actual email sending is simulated by database notifications/member adding by email, which is suitable for the project scope.
