-- ============================================================
--  LTW GYM — SQLite Database Schema
--  Active application schema
-- ============================================================

PRAGMA foreign_keys = ON;

-- Drop existing tables to allow re-initialisation
PRAGMA foreign_keys = OFF;
DROP TABLE IF EXISTS ClassReviews;
DROP TABLE IF EXISTS PhysicalAssessments;
DROP TABLE IF EXISTS PrivateBookings;
DROP TABLE IF EXISTS ClassEnrollments;
DROP TABLE IF EXISTS TrainerAttributes;
DROP TABLE IF EXISTS Classes;
DROP TABLE IF EXISTS Equipment;
DROP TABLE IF EXISTS Users;
PRAGMA foreign_keys = ON;


-- role: 'member' | 'trainer' | 'admin'
CREATE TABLE IF NOT EXISTS Users (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    username        TEXT    NOT NULL UNIQUE,
    email           TEXT    NOT NULL UNIQUE,
    password_hash   TEXT    NOT NULL,
    full_name       TEXT    NOT NULL,
    role            TEXT    NOT NULL DEFAULT 'member'
                                CHECK(role IN ('member','trainer','admin')),
    plan            TEXT    NOT NULL DEFAULT 'none'
                                CHECK(plan IN ('none','starter','pro','elite')),
    is_active       INTEGER NOT NULL DEFAULT 1,
    created_at      TEXT    NOT NULL DEFAULT (datetime('now')),
    profile_picture TEXT    DEFAULT NULL,
    payment_method  TEXT    DEFAULT NULL,
    payment_summary TEXT    DEFAULT NULL,
    bio             TEXT    DEFAULT NULL
);

-- Multi-valued trainer attributes (specializations, certifications).
-- type: 'specialization' | 'certification'
CREATE TABLE IF NOT EXISTS TrainerAttributes (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    trainer_id INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    type       TEXT    NOT NULL
                       CHECK(type IN ('specialization','certification')),
    value      TEXT    NOT NULL
);

-- category: 'mobility' | 'strength' | 'cardio' | 'functional'
-- level: 'beginner' | 'intermediate' | 'advanced'
-- day_of_week: 'mon' | 'tue' | 'wed' | 'thu' | 'fri' | 'sat' | 'sun'
CREATE TABLE IF NOT EXISTS Classes (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT    NOT NULL,
    description  TEXT    DEFAULT NULL,
    category     TEXT    NOT NULL
                         CHECK(category IN ('mobility','strength','cardio','functional')),
    level        TEXT    NOT NULL DEFAULT 'beginner'
                         CHECK(level IN ('beginner','intermediate','advanced')),
    trainer_id   INTEGER REFERENCES Users(id) ON DELETE SET NULL,
    day_of_week  TEXT    NOT NULL
                         CHECK(day_of_week IN ('mon','tue','wed','thu','fri','sat','sun')),
    start_time   TEXT    NOT NULL,
    duration_min INTEGER NOT NULL DEFAULT 60,
    capacity     INTEGER NOT NULL DEFAULT 20,
    is_active    INTEGER NOT NULL DEFAULT 1
);

-- status: 'enrolled' | 'waitlist'
CREATE TABLE IF NOT EXISTS ClassEnrollments (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id    INTEGER NOT NULL REFERENCES Classes(id) ON DELETE CASCADE,
    member_id   INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    status      TEXT    NOT NULL DEFAULT 'enrolled'
                         CHECK(status IN ('enrolled','waitlist')),
    enrolled_at TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE(class_id, member_id)
);

-- category: 'cardio' | 'strength' | 'functional' | 'recovery'
-- status: 'available' | 'in-use' | 'maintenance'
CREATE TABLE IF NOT EXISTS Equipment (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    name           TEXT    NOT NULL,
    description    TEXT    DEFAULT NULL,
    category       TEXT    NOT NULL
                            CHECK(category IN ('cardio','strength','functional','recovery')),
    status         TEXT    NOT NULL DEFAULT 'available'
                            CHECK(status IN ('available','in-use','maintenance')),
    equipment_code TEXT    NOT NULL UNIQUE,
    zone           TEXT    DEFAULT NULL
);

-- Class reviews
CREATE TABLE IF NOT EXISTS ClassReviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id   INTEGER NOT NULL REFERENCES Classes(id) ON DELETE CASCADE,
    member_id  INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    rating     REAL NOT NULL CHECK(rating >= 0.5 AND rating <= 5.0),
    comment    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE(class_id, member_id)
);

-- Physical assessments
CREATE TABLE IF NOT EXISTS PhysicalAssessments (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id        INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    trainer_id       INTEGER REFERENCES Users(id) ON DELETE SET NULL,
    assessment_date  TEXT NOT NULL DEFAULT (date('now')),
    weight           REAL NOT NULL,
    body_fat_percent REAL NOT NULL,
    muscle_mass      REAL NOT NULL,
    height           REAL NOT NULL,
    notes            TEXT DEFAULT NULL,
    created_at       TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Private bookings
-- "completed" is a display-only label: status='confirmed' + booking_date < today
CREATE TABLE IF NOT EXISTS PrivateBookings (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id    INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    trainer_id   INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    booking_date TEXT NOT NULL,
    booking_time TEXT NOT NULL,
    status       TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'confirmed', 'cancelled')),
    notes        TEXT DEFAULT NULL,
    created_at   TEXT NOT NULL DEFAULT (datetime('now')),
    UNIQUE(trainer_id, booking_date, booking_time)
);


-- ============================================================
--  SEED DATA
--  All accounts use password: 12345678
--
--  User IDs (insertion order):
--    1  admin      — admin
--    2  trainer    — trainer  (Strength & Conditioning)
--    3  coachana   — trainer  (Mobility & Recovery)
--    4  elite      — member   ELITE  (card on file)
--    5  sofia      — member   PRO    (mbway on file)
--    6  tiago      — member   STARTER (card on file)
--    7  ines       — member   PRO    (card on file)
--    8  member     — member   none   (no payment, no access)
--    9  pro        — member   PRO    (mbway on file)
--   10  starter    — member   STARTER (card on file)
-- ============================================================

INSERT INTO Users (username, email, password_hash, full_name, role, plan, payment_method, payment_summary, bio) VALUES
    -- Admin
    ('admin',  'admin@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Gym Admin', 'admin', 'none', NULL, NULL, NULL),

    -- Trainers (no plan, no payment — they work here)
    ('trainer', 'trainer@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Carlos Matos', 'trainer', 'none', NULL, NULL,
     'Strength and conditioning coach with over a decade on the gym floor. I focus on solid technique, progressive overload, and helping members move pain-free.'),

    ('coachana', 'coachana@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Ana Ferreira', 'trainer', 'none', NULL, NULL,
     'Mobility and recovery specialist. My sessions blend yoga, breathwork, and functional range training to keep you flexible and resilient.'),

    -- Members — ELITE (private sessions + assessments + classes)
    ('elite', 'elite@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'João Santos', 'member', 'elite', 'card', '•••• 4242 | 08/28', NULL),

    -- Members — PRO (assessments + classes, no private sessions)
    ('sofia', 'sofia@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Sofia Martins', 'member', 'pro', 'mbway', '9•••••321', NULL),

    -- Members — STARTER (classes only)
    ('tiago', 'tiago@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Tiago Costa', 'member', 'starter', 'card', '•••• 1234 | 11/27', NULL),

    -- Members — PRO
    ('ines', 'ines@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Inês Rocha', 'member', 'pro', 'card', '•••• 5678 | 03/29', NULL),

    -- Member with no plan (cannot enrol, cannot see equipment)
    ('member', 'member@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Miguel Silva', 'member', 'none', NULL, NULL, NULL),

    -- Members — PRO
    ('pro', 'pro@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Rita Oliveira', 'member', 'pro', 'mbway', '9•••••654', NULL),

    -- Members — STARTER
    ('starter', 'starter@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Rui Faria', 'member', 'starter', 'card', '•••• 9012 | 07/27', NULL);


-- ─── Trainer attributes ───────────────────────────────────────────
-- Carlos (id 2): Strength & Conditioning
INSERT INTO TrainerAttributes (trainer_id, type, value) VALUES
    (2, 'specialization', 'Strength Training'),
    (2, 'specialization', 'Olympic Lifting'),
    (2, 'specialization', 'Conditioning'),
    (2, 'certification',  'NSCA-CSCS'),
    (2, 'certification',  'CrossFit Level 2');

-- Ana (id 3): Mobility & Recovery
INSERT INTO TrainerAttributes (trainer_id, type, value) VALUES
    (3, 'specialization', 'Yoga'),
    (3, 'specialization', 'Mobility'),
    (3, 'specialization', 'Recovery'),
    (3, 'certification',  'RYT-500'),
    (3, 'certification',  'FRC Mobility Specialist');


-- ─── Classes ─────────────────────────────────────────────────────
-- Ana (id 3): mobility / recovery-focused
-- Carlos (id 2): strength / cardio / functional
--
-- Class IDs (insertion order):
--   1  Yoga Flow         ana(3)     mon  07:30  60 min  cap 15
--   2  Iron Foundations  carlos(2)  wed  12:00  75 min  cap 10
--   3  Metcon Blast      carlos(2)  fri  18:00  45 min  cap 20
--   4  Pilates Core      ana(3)     tue  09:00  60 min  cap 12
--   5  Kettlebell HIIT   carlos(2)  thu  17:30  50 min  cap 16
--   6  Power Sprint      carlos(2)  sat  10:00  30 min  cap  2  ← fills fast
--   7  Mobility Reset    ana(3)     sun  11:00  45 min  cap  8
--   8  Strength Circuit  carlos(2)  mon  18:30  60 min  cap  6
--   9  Functional Core   ana(3)     wed  19:00  50 min  cap  5

INSERT INTO Classes (name, description, category, level, trainer_id, day_of_week, start_time, duration_min, capacity) VALUES
    ('Yoga Flow',
     'Enhance your range of motion and mental focus in this guided session.',
     'mobility', 'beginner', 3, 'mon', '07:30', 60, 15),

    ('Iron Foundations',
     'Master the fundamental barbell movements with professional supervision.',
     'strength', 'advanced', 2, 'wed', '12:00', 75, 10),

    ('Metcon Blast',
     'High-energy conditioning designed to push your cardiovascular limits.',
     'cardio', 'advanced', 2, 'fri', '18:00', 45, 20),

    ('Pilates Core',
     'Low-impact core strengthening for all levels.',
     'mobility', 'beginner', 3, 'tue', '09:00', 60, 12),

    ('Kettlebell HIIT',
     'Explosive full-body session combining kettlebell drills and conditioning.',
     'functional', 'intermediate', 2, 'thu', '17:30', 50, 16),

    ('Power Sprint',
     'A short high-intensity session — only two spots available.',
     'cardio', 'intermediate', 2, 'sat', '10:00', 30, 2),

    ('Mobility Reset',
     'Gentle mobility work for recovery and posture correction.',
     'mobility', 'beginner', 3, 'sun', '11:00', 45, 8),

    ('Strength Circuit',
     'Rotating stations for compound strength movements.',
     'strength', 'intermediate', 2, 'mon', '18:30', 60, 6),

    ('Functional Core',
     'Core stability and full-body functional movement patterns.',
     'functional', 'beginner', 3, 'wed', '19:00', 50, 5);


-- ─── Class Enrollments ───────────────────────────────────────────
-- Rules enforced:
--   • Only members (ids 4–10) — never trainers or admin
--   • Every enrolled member has plan != 'none'
--   • miguel (id 8, plan='none') is not enrolled anywhere
--   • Power Sprint (id 6, cap=2): joao+sofia fill it; tiago on waitlist

INSERT INTO ClassEnrollments (class_id, member_id, status) VALUES
    -- Yoga Flow (1, cap 15)
    (1, 4, 'enrolled'),   -- joao  (elite)
    (1, 5, 'enrolled'),   -- sofia (pro)
    (1, 7, 'enrolled'),   -- ines  (pro)

    -- Iron Foundations (2, cap 10)
    (2, 4, 'enrolled'),   -- joao  (elite)
    (2, 5, 'enrolled'),   -- sofia (pro)
    (2, 6, 'enrolled'),   -- tiago (starter)
    (2, 7, 'enrolled'),   -- ines  (pro)
    (2, 9, 'enrolled'),   -- rita  (pro)
    (2, 10,'enrolled'),   -- rui   (starter)

    -- Metcon Blast (3, cap 20)
    (3, 4, 'enrolled'),   -- joao  (elite)
    (3, 5, 'enrolled'),   -- sofia (pro)
    (3, 7, 'enrolled'),   -- ines  (pro)
    (3, 10,'waitlist'),   -- rui   (starter) — waitlisted

    -- Pilates Core (4, cap 12)
    (4, 5, 'enrolled'),   -- sofia (pro)
    (4, 7, 'enrolled'),   -- ines  (pro)
    (4, 9, 'enrolled'),   -- rita  (pro)

    -- Kettlebell HIIT (5, cap 16)
    (5, 4, 'enrolled'),   -- joao  (elite)
    (5, 6, 'enrolled'),   -- tiago (starter)
    (5, 9, 'enrolled'),   -- rita  (pro)

    -- Power Sprint (6, cap 2 — FULL)
    (6, 4, 'enrolled'),   -- joao  (elite)
    (6, 5, 'enrolled'),   -- sofia (pro)
    (6, 6, 'waitlist'),   -- tiago (starter) — waitlisted, class full

    -- Mobility Reset (7, cap 8)
    (7, 5, 'enrolled'),   -- sofia (pro)
    (7, 7, 'enrolled'),   -- ines  (pro)
    (7, 9, 'enrolled'),   -- rita  (pro)

    -- Strength Circuit (8, cap 6)
    (8, 4, 'enrolled'),   -- joao  (elite)
    (8, 6, 'enrolled'),   -- tiago (starter)
    (8, 10,'enrolled'),   -- rui   (starter)

    -- Functional Core (9, cap 5)
    (9, 5, 'enrolled'),   -- sofia (pro)
    (9, 7, 'enrolled'),   -- ines  (pro)
    (9, 9, 'enrolled');   -- rita  (pro)


-- ─── Equipment ───────────────────────────────────────────────────
INSERT INTO Equipment (name, description, category, status, equipment_code, zone) VALUES
    ('Treadmill #1',      'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.', 'cardio',    'available',   'TM-001',  'Cardio Zone'),
    ('Treadmill #2',      'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.', 'cardio',    'in-use',      'TM-002',  'Cardio Zone'),
    ('Spin Bike #1',      'Studio-class indoor cycle with magnetic resistance and LCD monitor.',                 'cardio',    'available',   'SB-001',  'Cardio Zone'),
    ('Spin Bike #2',      'Studio-class indoor cycle with magnetic resistance and LCD monitor.',                 'cardio',    'in-use',      'SB-002',  'Cardio Zone'),
    ('Rowing Machine',    'Air-resistance rowing ergometer with split-time display.',                            'cardio',    'available',   'RW-001',  'Cardio Zone'),
    ('Elliptical #1',     'Cross-trainer elliptical with 20 resistance levels and moving handlebars.',           'cardio',    'maintenance', 'EL-001',  'Cardio Zone'),
    ('Squat Rack #1',     'Heavy-duty power rack rated to 400 kg with adjustable safety bars.',                  'strength',  'available',   'SR-001',  'Strength Zone'),
    ('Squat Rack #2',     'Heavy-duty power rack rated to 400 kg with adjustable safety bars.',                  'strength',  'in-use',      'SR-002',  'Strength Zone'),
    ('Flat Bench #1',     'Olympic flat bench press with 300 kg capacity.',                                      'strength',  'available',   'FB-001',  'Strength Zone'),
    ('Cable Machine',     'Dual-pulley functional trainer with 200 cable attachment points.',                    'strength',  'available',   'CM-001',  'Strength Zone'),
    ('Leg Press',         '45-degree leg press machine with 500 kg capacity and adjustable back rest.',         'strength',  'maintenance', 'LP-001',  'Strength Zone'),
    ('Kettlebell Set',    'Full cast-iron kettlebell rack from 4 kg to 48 kg.',                                  'functional','available',   'KB-001',  'Functional Zone'),
    ('Battle Ropes',      'Heavy-duty 15 m battle ropes anchored to the wall.',                                  'functional','in-use',      'BR-001',  'Functional Zone'),
    ('TRX Suspension',    'Ceiling-mounted TRX system with 4 anchor points.',                                   'functional','available',   'TRX-001', 'Functional Zone'),
    ('Foam Roller Station','Recovery station with multiple foam rollers and mobility tools.',                    'recovery',  'available',   'FR-001',  'Recovery Zone'),
    ('Massage Gun',       'Percussive therapy device available at the recovery desk.',                           'recovery',  'in-use',      'MG-001',  'Recovery Zone'),
    ('Stretch Table',     'Adjustable table for assisted stretching and mobility drills.',                       'recovery',  'maintenance', 'ST-001',  'Recovery Zone');


-- ─── Class Reviews ───────────────────────────────────────────────
-- Only members enrolled in the class can review it.
INSERT INTO ClassReviews (class_id, member_id, rating, comment, created_at) VALUES
    -- Yoga Flow (1) — enrolled: joao(4), sofia(5), ines(7)
    (1, 4, 5.0, 'Incredible session. Really unlocked my hips and shoulders — I leave feeling completely reset.', '2026-05-05'),
    (1, 5, 4.0, 'Loved the flow and the pace. Ana brings great energy to every class.', '2026-05-06'),

    -- Iron Foundations (2) — enrolled: joao, sofia, tiago, ines, rita, rui
    (2, 4, 5.0, 'Iron Foundations transformed the way I approach the bar. Carlos is a brilliant coach.', '2026-05-03'),
    (2, 5, 4.0, 'Great focus on form. Came in as an intermediate, left feeling much more confident.', '2026-05-04'),
    (2, 6, 3.0, 'Tough for my current level but I could follow along. Will definitely return.', '2026-05-10'),

    -- Metcon Blast (3) — enrolled: joao, sofia, ines
    (3, 4, 4.0, 'Absolutely brutal — left a puddle on the floor. In the best possible way.', '2026-05-08'),
    (3, 5, 3.5, 'Very intense. Great if you want to be pushed hard. Not for the faint-hearted!', '2026-05-09'),

    -- Kettlebell HIIT (5) — enrolled: joao, tiago, rita
    (5, 4, 5.0, 'Kettlebell HIIT is now my favourite class. Non-stop, effective, and actually fun.', '2026-05-12'),

    -- Strength Circuit (8) — enrolled: joao, tiago, rui
    (8, 4, 4.0, 'Solid circuit, well structured with great variety of movements.', '2026-05-07'),
    (8, 6, 5.0, 'Best class at the gym for compound work. Love every session.', '2026-05-11');


-- ─── Physical Assessments ────────────────────────────────────────
-- Requires PRO or ELITE plan: joao(4)=elite, sofia(5)=pro, ines(7)=pro, rita(9)=pro
INSERT INTO PhysicalAssessments (member_id, trainer_id, assessment_date, weight, body_fat_percent, muscle_mass, height, notes) VALUES
    -- João (4, elite) — 3 assessments by Carlos (2): clear downward trend in body fat
    (4, 2, '2026-03-10', 82.0, 19.5, 34.2, 180.0,
     'Starting assessment. Good muscle base, needs conditioning work and body fat reduction.'),
    (4, 2, '2026-04-08', 80.5, 18.2, 34.9, 180.0,
     'Excellent progress. Body fat down 1.3 pp, lean mass slightly up. Keep the progressive overload.'),
    (4, 2, '2026-05-06', 79.0, 17.0, 35.5, 180.0,
     'Great recomposition across 2 months. Ready to transition to a strength-focused phase.'),

    -- Sofia (5, pro) — 2 assessments by Ana (3)
    (5, 3, '2026-04-15', 63.0, 24.5, 22.8, 165.0,
     'Initial assessment. Goals: core strength, improve posture, reduce body fat by ~3%.'),
    (5, 3, '2026-05-13', 62.2, 23.1, 23.2, 165.0,
     'Good progress after 4 weeks. Core stability significantly improved. On track.'),

    -- Inês (7, pro) — 1 assessment by Carlos (2)
    (7, 2, '2026-05-20', 58.5, 21.0, 21.4, 162.0,
     'First assessment. Solid baseline. Targets: upper body strength and glute development.'),

    -- Rita (9, pro) — 1 assessment by Ana (3)
    (9, 3, '2026-05-22', 70.0, 26.0, 26.5, 172.0,
     'Initial assessment. Focus on mobility, functional fitness, and gradual fat loss.');


-- ─── Private Bookings ────────────────────────────────────────────
-- Only ELITE members can book: joao (id 4) is the only elite member.
--
-- Past sessions (booking_date < today) with status='confirmed'
--   → the app displays these as "completed" automatically.
-- A cancelled session is included for UI variety.
-- Future sessions show as "confirmed" or "pending".

INSERT INTO PrivateBookings (member_id, trainer_id, booking_date, booking_time, status, notes) VALUES
    -- Past — shown as "completed" in the UI
    (4, 2, '2026-05-05', '10:00', 'confirmed',
     'Deadlift technique — setup, bracing, and hinge pattern.'),
    (4, 3, '2026-05-12', '09:00', 'confirmed',
     'Hip mobility and thoracic spine opening session.'),
    (4, 2, '2026-05-19', '14:00', 'confirmed',
     'Olympic lifting intro — snatch footwork and pull drills.'),

    -- Past — cancelled
    (4, 3, '2026-05-21', '09:00', 'cancelled',
     'Cancelled by member — scheduling conflict.'),

    -- Future — confirmed (trainer accepted)
    (4, 2, '2026-06-02', '10:00', 'confirmed',
     'Deadlift accessories and posterior chain work.'),

    -- Future — pending (awaiting trainer confirmation)
    (4, 3, '2026-06-04', '09:00', 'pending',
     'Mobility deep dive — hips, shoulders, and ankle prep.'),
    (4, 2, '2026-06-10', '14:00', 'pending',
     'Clean and jerk — intro to the second Olympic lift.');
