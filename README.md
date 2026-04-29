# ltw12g07

## Features

**All users:**
- [x] Register a new account.
- [x] Log in and out.
- [ ] Edit their profile, including name, username, password, and profile photo.

**Members:**
- [ ] Browse the schedule of available fitness classes, filtering by type, trainer, day, or time.
- [x] Enroll in and cancel enrollment from upcoming classes, subject to capacity limits.
- [ ] View trainer profiles, including their specializations and the classes they teach.
- [x] Check the current availability of equipment in the main training area.
- [ ] Leave ratings and reviews for classes they have attended.

**Trainers:**
- [ ] Manage their public profile, including bio, specializations, and certifications.
- [ ] View the roster of members enrolled in their classes.
- [x] Track and manage their assigned class schedule.

**Admins:**
- [ ] Manage members and trainers (create, update, and deactivate accounts).
- [ ] Manage the class catalog (create, edit, and remove classes) and assign trainers to them.
- [ ] Manage equipment in the main training area (add, update availability status, and remove items).
- [ ] Elevate a user to admin status.
- [ ] Oversee and ensure the smooth operation of the entire system.

**Extra:**
- [x] **Waitlist logic:** Members are automatically waitlisted when a class reaches capacity.
- [x] **Role-based dashboards:** Members, trainers, and admins are routed to separate dashboard views.
- [x] **Role protection:** Dashboard pages and booking actions enforce authenticated roles.
- [x] **CSRF protection:** State-changing POST requests require CSRF tokens.
- [x] **Equipment filtering:** Equipment can be filtered by category, status, and search text.
- [x] **Flash messages:** Login, registration, booking, and cancellation flows show one-time feedback messages.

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
