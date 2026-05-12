# Debugged Trips - OOP / MVC Notes

This project is a simple native PHP implementation, but it still follows the required Software Engineering structure.

## MVC-style Structure

- `models/` contains the domain/data classes: `User`, `Trip`, `Activity`, `Expense`, `Poll`, `Document`, `Notification`, and `AuditLog`.
- `controllers/` contains action coordinator classes: `AuthController` and `TripController`.
- `pages/`, `auth/`, and `admin/` act as the view layer. They display forms, tables, cards, and call model/controller logic.
- `config/database.php` contains the database Singleton.

## OOP Classes and Main Responsibilities

- `User`: register, login, search users, update roles, delete users.
- `Trip`: create trips, add members, list trips, update details, mark settled.
- `Activity`: add activity, conflict detection, approve/reject activity, RSVP, comments.
- `Expense`: add expenses, calculate balances, and produce minimum settlement transactions.
- `ExpenseSplitStrategy`: interface used for expense splitting algorithms.
- `EqualSplitStrategy`: splits one expense equally between selected members.
- `CustomSplitStrategy`: supports uneven/custom split values entered by the user.
- `Poll`: create poll, vote, close poll, calculate poll results.
- `Document`: save uploaded files and check permission-based access.
- `Notification`: send and read notifications.
- `AuditLog`: record important system changes.

## Design Patterns Used

### 1. Singleton Pattern

Used in `Database` to ensure the application uses one shared PDO connection. This avoids creating many database connections and keeps database access centralized.

### 2. MVC Architectural Pattern

The project uses a simple MVC-style organization:

- Models handle data and business logic.
- Views/pages handle the user interface.
- Controllers coordinate actions such as authentication and trip invitation.

### 3. Strategy Pattern

Applied in the expense module. The expense page chooses the required split algorithm at runtime:

- `EqualSplitStrategy` for equal splitting.
- `CustomSplitStrategy` for uneven splitting.

Both classes implement the same `ExpenseSplitStrategy` interface, so the `Expense` model can save the expense without caring which split algorithm was used. This makes the expense module easier to extend later if another splitting method is added.

## Why this is still simple

The project avoids complex routing and frameworks because the course allows PHP Native. The structure is kept understandable for a student demo while still containing OOP classes, MVC separation, role authorization, CRUD, file upload, AJAX conflict check, and MySQL persistence.

Controller Refactor Note
----------------------
This version moves the request-handling logic out of the page files and into real controller classes.

Controllers now include:
- AuthController: login, register, logout
- TripController: create/delete trips, add members, update trip roles, fetch trip data
- ActivityController: add activities, approve/reject, RSVP, comments, delete, conflict-check endpoint
- ExpenseController: add/delete expenses, run split strategies, calculate balances and settlements
- PollController: create/delete/close/vote polls and close expired polls
- DocumentController: upload/delete/list documents and document access checks
- AdminController: manage users and user roles

The page files now mainly prepare the page, call the proper controller, and render HTML. This makes the project closer to a real simplified MVC structure while keeping the same UI and behavior.
