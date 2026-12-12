# STAT Test Cases and Test Log

Run each test in the browser, then fill in **Result** (Pass / Fail), **Date**, and **Notes**.
Keep this file as your "tested and debugged" proof for checklist item 21. If a test fails, write what
you changed to fix it in **Notes**.

Sample accounts: `admin@stat.test` / `Admin@123`, `maria@stat.test` / `Student@123`.

## A. Authentication and roles

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| A1 | Register with valid data | Fill the register form with a new email and a strong password | Account created, redirected to login with a success message | | | |
| A2 | Register with empty fields | Submit blank | Error message beside each required field | | | |
| A3 | Register with invalid email | Enter `abc` as the email | "Enter a valid email address" | | | |
| A4 | Register with weak password | Use `abc` / `12345678` | Password rule error; name and email stay filled in | | | |
| A5 | Register duplicate email | Use `maria@stat.test` | "That email is already registered" | | | |
| A6 | Login as student | maria@stat.test / Student@123 | Student dashboard opens | | | |
| A7 | Login wrong password | Wrong password | "Incorrect email or password" (no hint which part) | | | |
| A8 | Login lock | Fail 5 times in a row | "Too many failed attempts. Please wait ..." | | | |
| A9 | Remember email | Tick the box, log in, log out | Email is pre-filled on the login page | | | |
| A10 | Logout | Click Log out, then press Back and refresh | Redirected to login; protected pages need login again | | | |
| A11 | Guest access | Open `/pages/dashboard.php` while logged out | Redirected to login | | | |
| A12 | Student opens admin page | As student open `/pages/admin/users.php` | "Access denied" (403) page | | | |
| A13 | Admin login | admin@stat.test / Admin@123 | Admin dashboard with system counts | | | |

## B. Subjects (CRUD)

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| B1 | Add subject | Subjects → Add subject | Saved; appears in list | | | |
| B2 | Empty name | Submit blank name | "Subject name is required." | | | |
| B3 | Duplicate name | Add the same subject name again | "You already have a subject with this name." | | | |
| B4 | Edit subject | Change the code and save | List shows the new code | | | |
| B5 | Search subjects | Search `WS` | Only matching subjects shown | | | |
| B6 | Delete subject with tasks | Delete "Web Systems and Technologies" | Browser asks to confirm; then blocked with "still has N tasks" | | | |
| B7 | Delete empty subject | Add a subject, delete it | Confirm, then deleted | | | |
| B8 | Open another student's subject | Edit `?id=` of a subject owned by Juan while logged in as Maria | "That subject could not be found." | | | |

## C. Tasks (CRUD, validation, uploads)

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| C1 | Add task | Fill every field and save | Saved; appears in list; counts on dashboard update | | | |
| C2 | Blank form | Submit empty | Errors for title, subject, and due date; nothing saved | | | |
| C3 | Invalid date | Type `2026-02-31` (use the URL/dev tools to bypass the picker) | "Due date must be a valid date." | | | |
| C4 | Sticky values | Submit with an error | Other fields keep what you typed | | | |
| C5 | Task without subjects | New student opens Add task | Message asking to add a subject first | | | |
| C6 | Edit task | Change title and priority | Changes shown in list and detail page | | | |
| C7 | Quick status change | Change status in the list and click Save | Status updates; dashboard counts change | | | |
| C8 | Delete task | Click Delete | Confirm dialog; then removed | | | |
| C9 | View by ID | Open `view.php?id=<your task>` | Detail page opens | | | |
| C10 | View someone else's task | As Maria open the id of one of Juan's tasks | "Task not found" page | | | |
| C11 | View missing task | Open `view.php?id=99999` | "Task not found" page | | | |
| C12 | Upload valid file | Attach a small PDF | Saved; link appears on the detail page; file downloads | | | |
| C13 | Upload too large | Attach a file over 2 MB | "The file must be 2 MB or smaller." | | | |
| C14 | Upload wrong type | Attach a `.exe` or `.php` file | "Allowed file types: ..." | | | |
| C15 | Replace / remove file | Edit task, tick "Remove this file" | File removed from the task and from `uploads/` | | | |
| C16 | Direct file access | Open `/stat/uploads/<stored name>` in the browser | Blocked (403) | | | |

## D. Search, filter, export

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| D1 | Search tasks | Search `final` | Only matching tasks | | | |
| D2 | Filter by status | Status = Completed | Only completed tasks | | | |
| D3 | Combine filters | Priority = High + Status = Pending | Only tasks matching both | | | |
| D4 | No results | Search `zzzz` | "No tasks match your search or filters." | | | |
| D5 | Sorting | Sort by Priority | High first, then Medium, then Low | | | |
| D6 | Export CSV | Click Export CSV | `stat-tasks-....csv` downloads and opens in Excel | | | |
| D7 | Export with no results | Filter to nothing, click Export | Message "There are no tasks to export" | | | |
| D8 | Overdue marking | View a task whose date has passed and is not completed | Red marker and "N days overdue" | | | |

## E. Admin

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| E1 | Add student account | Students → Add account | Account created; new student can log in | | | |
| E2 | Edit without password | Edit an account, leave password blank | Saved; old password still works | | | |
| E3 | Reset password | Edit an account with a new password | New password works, old one does not | | | |
| E4 | Duplicate email | Use an email that already exists | "Another account already uses this email." | | | |
| E5 | Search accounts | Search `maria` | Only Maria is listed | | | |
| E6 | Delete student | Delete a student | Confirm; account, subjects, tasks, and files removed | | | |
| E7 | Delete yourself | Admin row has no Delete button; POST manually if you want to test | "You cannot delete your own account." | | | |
| E8 | View all tasks | All tasks → filter by student | Only that student's tasks; no Edit/Delete buttons | | | |
| E9 | Activity page | Open Activity after doing a few actions | Latest task changes and `activity.log` lines appear | | | |

## F. Security and errors

| ID | Test | Steps | Expected result | Result | Date | Notes |
|----|------|-------|-----------------|--------|------|-------|
| F1 | SQL injection | Login email: `' OR 1=1 --` | Rejected (invalid email / incorrect login) | | | |
| F2 | XSS | Add a task titled `<script>alert(1)</script>` | Shown as plain text; no popup | | | |
| F3 | Database down | Stop MySQL, open the dashboard | Friendly message; no stack trace; entry in `logs/error.log` | | | |
| F4 | CSRF | Submit a delete form after removing the hidden `csrf_token` field (dev tools) | "Your session expired" message; nothing deleted | | | |
| F5 | Session ID changes | Note the `PHPSESSID` cookie before and after login | Value is different after login | | | |
