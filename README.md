# ltw12g07

## Features

**All users:**
- [x] Register a new account.
- [x] Log in and out.
- [x] Edit their profile, including name, username, password, and profile photo.

**Members:**
- [x] Browse the schedule of available fitness classes, filtering by type, trainer, day, or time.
- [x] Enroll in and cancel enrollment from upcoming classes, subject to capacity limits.
- [x] View trainer profiles, including their specializations and the classes they teach.
- [x] Check the current availability of equipment in the main training area.
- [x] Leave ratings and reviews for classes they have attended.

**Trainers:**
- [x] Manage their public profile, including bio, specializations, and certifications.
- [x] View the roster of members enrolled in their classes.
- [x] Track and manage their assigned class schedule.

**Admins:**
- [x] Manage members and trainers (create, update, and deactivate accounts).
- [x] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [x] Manage equipment in the main training area (add, update availability status, and remove items).
- [x] Elevate a user to admin status.
- [x] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] **Membership Plans:** Tiered memberships (Starter, Pro, Elite) gate access to features; members can subscribe, upgrade, or downgrade via a simulated payment flow supporting Credit/Debit Card and MBWay, including decline simulation.
- [x] **Personal Training Bookings:** Elite members can browse trainer availability and book one-on-one sessions; trainers confirm, decline, or cancel bookings from their dashboard.
- [x] **Physical Assessments:** Trainers record physical metrics (weight, body fat, muscle mass) for Pro and Elite members, with a visual progress history across sessions.
- [x] **Class Waitlist:** When a class reaches capacity, members are automatically waitlisted and promoted when a spot opens.
- [x] **Role-based Dashboards:** Members, trainers, and admins each have a dedicated dashboard with contextual information and quick actions.
- [x] **AJAX-driven Interactions:** Class enrollment/cancellation, review deletion, session status updates (confirm/decline/cancel), and schedule and equipment filtering all update without a page reload.
- [x] **Trainer Schedule View:** Trainers see their weekly class schedule on their dashboard and can filter the class list to show only their own classes.
- [x] **Admin Inline Editing:** Admins can edit any user's profile directly on the public profile page, including role, plan, password, and trainer attributes.
- [x] **Dynamic Profile Editing:** The own profile page toggles between read-only and editable state without a page reload, with live photo preview and repeatable fields for specializations and certifications.
- [x] **CSRF Protection:** All state-changing POST requests are protected with anti-CSRF tokens.
- [x] **Secure File Uploads:** Profile picture uploads are validated by MIME type and file size before being stored.
- [x] **Flash Messages:** One-time feedback messages are displayed across all flows and auto-hide after 3.5 seconds.

---

## First Delivery Details (HTML & CSS)

### Pages included
- `index.html` - Homepage with hero, features and membership plans
- `classes.html` - Class listing with filter sidebar
- `login.html` - Member login page

### CSS organization
- `css/reset.css` - Browser reset and default normalization
- `css/base.css` - Design tokens, typography and global styles
- `css/components.css` - Reusable UI components (buttons, cards, forms, badges)
- `css/layout.css` - Header, footer, grid and responsive layout rules
- `css/pages.css` - Page-specific styles (hero, classes layout, auth page)

---

## Running

**For the First Delivery (Static HTML/CSS):**
Simply open `index.html` in your browser. You can navigate through all pages using the provided links.

---

## Final Delivery Details (PHP & SQLite)

### 1. Requirements
- PHP 8.0 or higher
- SQLite3 extension enabled

### 2. Initializing the Database
Before running the application for the first time, you need to create the database and seed it with the initial testing data.
Run the following command from the root folder of the project:

```bash
sqlite3 database/gym.db < database/schema.sql
```

*(If you ever want to reset the database to its default state, just delete `database/gym.db` and run the command again).*

### 3. Running the Server
Start the built-in PHP development server by running this command in the project root:

```bash
php -S localhost:8000
```

### 4. Testing the Application
Open your browser and navigate to `http://localhost:8000`.

#### Test Accounts

All passwords are `12345678`.

| Username | Role | Plan | Notes |
|---|---|---|---|
| `admin` | Admin | — | Full management access |
| `trainer` | Trainer | — | Strength & conditioning (Carlos Matos) |
| `coachana` | Trainer | — | Mobility & recovery (Ana Ferreira) |
| `elite` | Member | Elite | Private sessions + assessments + classes |
| `pro` | Member | Pro | Assessments + classes |
| `starter` | Member | Starter | Classes only |
| `member` | Member | None | No plan — restricted access |
| `sofia` | Member | Pro | Additional pro member |
| `tiago` | Member | Starter | Additional starter member |
| `ines` | Member | Pro | Additional pro member |

#### Payment Simulation

The payment page is a simulation — no real charges are made.

**To trigger a successful payment**, use any plausible card or phone number:
- Card: `4111 1111 1111 1111`, expiry any future date (e.g. `12/28`), CVV any 3 digits
- MBWay: any valid Portuguese number (9 digits starting with 9, e.g. `912345678`)

**To trigger a declined payment**, use the designated test values:
- Card number: `4000 0000 0000 0002`
- MBWay phone: `900000000`

> Members with a saved payment method will use it by default. Click **"Change method"** to enter new details and test the decline flow.
