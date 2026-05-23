-- ============================================================
--  LTW GYM - SQLite Database Schema
--  Active application schema
-- ============================================================

PRAGMA foreign_keys = ON;

-- Drop existing tables to allow re-initialization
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
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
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

-- ============================================================
--  SEED DATA
-- ============================================================

-- Seed accounts all use password: 12345678
INSERT OR IGNORE INTO Users (username, email, password_hash, full_name, role) VALUES
    ('admin', 'admin@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Gym Admin', 'admin'),
    ('treinador', 'treinador@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Treinador Teste', 'trainer'),
    ('membro', 'membro@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Membro Teste', 'member'),
    ('pro', 'pro@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Membro Pro', 'member'),
    ('starter', 'starter@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Membro Starter', 'member'),
    ('coachana', 'ana@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Ana Coach', 'trainer'),
    ('sofia', 'sofia@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Sofia Martins', 'member'),
    ('tiago', 'tiago@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Tiago Costa', 'member'),
    ('ines', 'ines@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Ines Rocha', 'member'),
    ('miguel', 'miguel@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Miguel Silva', 'member');

-- Give the test member an active plan so booking/waitlist can be demoed.
UPDATE Users SET plan = 'elite' WHERE username = 'membro';
UPDATE Users SET plan = 'pro' WHERE username = 'pro';
UPDATE Users SET plan = 'starter' WHERE username = 'starter';
UPDATE Users SET plan = 'pro' WHERE username = 'sofia';



-- Public profile bios for the seeded trainers.
UPDATE Users SET
    bio = 'Strength and conditioning coach with over a decade on the gym floor. I focus on solid technique, progressive overload, and helping members move pain-free.'
WHERE username = 'treinador';

UPDATE Users SET
    bio = 'Mobility and recovery specialist. My sessions blend yoga, breathwork, and functional range training to keep you flexible and resilient.'
WHERE username = 'coachana';

-- Specializations & certifications (one row per value).
INSERT OR IGNORE INTO TrainerAttributes (trainer_id, type, value)
SELECT u.id, 'specialization', v.value
FROM Users u
JOIN (SELECT 'Strength Training' AS value UNION ALL SELECT 'Olympic Lifting' UNION ALL SELECT 'Conditioning') v
WHERE u.username = 'treinador';

INSERT OR IGNORE INTO TrainerAttributes (trainer_id, type, value)
SELECT u.id, 'certification', v.value
FROM Users u
JOIN (SELECT 'NSCA-CSCS' AS value UNION ALL SELECT 'CrossFit Level 2') v
WHERE u.username = 'treinador';

INSERT OR IGNORE INTO TrainerAttributes (trainer_id, type, value)
SELECT u.id, 'specialization', v.value
FROM Users u
JOIN (SELECT 'Yoga' AS value UNION ALL SELECT 'Mobility' UNION ALL SELECT 'Recovery') v
WHERE u.username = 'coachana';

INSERT OR IGNORE INTO TrainerAttributes (trainer_id, type, value)
SELECT u.id, 'certification', v.value
FROM Users u
JOIN (SELECT 'RYT-500' AS value UNION ALL SELECT 'FRC Mobility Specialist') v
WHERE u.username = 'coachana';

INSERT OR IGNORE INTO Classes (name, description, category, level, trainer_id, day_of_week, start_time, duration_min, capacity) VALUES
    ('Yoga Flow', 'Enhance your range of motion and mental focus in this guided session.',
     'mobility', 'beginner', 2, 'mon', '07:30', 60, 15),
    ('Iron Foundations', 'Master the fundamental barbell movements with professional supervision.',
     'strength', 'advanced', 2, 'wed', '12:00', 75, 10),
    ('Metcon Blast', 'High-energy conditioning designed to push your cardiovascular limits.',
     'cardio', 'advanced', 2, 'fri', '18:00', 45, 20),
    ('Pilates Core', 'Low-impact core strengthening for all levels.',
     'mobility', 'beginner', 2, 'tue', '09:00', 60, 12),
    ('Kettlebell HIIT', 'Explosive full-body session combining kettlebell drills and conditioning.',
     'functional', 'intermediate', 2, 'thu', '17:30', 50, 16),
    ('Power Sprint', 'A short high-intensity session with only two training slots.',
     'cardio', 'intermediate', 4, 'sat', '10:00', 30, 2),
    ('Mobility Reset', 'Gentle mobility work for recovery and posture.',
     'mobility', 'beginner', 4, 'sun', '11:00', 45, 8),
    ('Strength Circuit', 'Rotating stations for compound strength movements.',
     'strength', 'intermediate', 2, 'mon', '18:30', 60, 6),
    ('Functional Core', 'Core stability and full-body functional patterns.',
     'functional', 'beginner', 4, 'wed', '19:00', 50, 5);

-- Initial enrollments for testing dashboards, capacity, and waitlist behavior.
-- The logged-in seed member "membro" is enrolled in Yoga Flow and can join the waitlist for Power Sprint.
INSERT OR IGNORE INTO ClassEnrollments (class_id, member_id, status) VALUES
    (1, 3, 'enrolled'),
    (2, 5, 'enrolled'),
    (2, 6, 'enrolled'),
    (3, 5, 'enrolled'),
    (3, 6, 'enrolled'),
    (3, 7, 'waitlist'),
    (5, 8, 'enrolled'),
    (6, 5, 'enrolled'),
    (6, 6, 'enrolled'),
    (8, 3, 'enrolled'),
    (8, 5, 'enrolled'),
    (9, 6, 'enrolled');

INSERT OR IGNORE INTO Equipment (name, description, category, status, equipment_code, zone) VALUES
    ('Treadmill #1', 'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.', 'cardio', 'available', 'TM-001', 'Cardio Zone'),
    ('Treadmill #2', 'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.', 'cardio', 'in-use', 'TM-002', 'Cardio Zone'),
    ('Spin Bike #1', 'Studio-class indoor cycle with magnetic resistance and LCD monitor.', 'cardio', 'available', 'SB-001', 'Cardio Zone'),
    ('Spin Bike #2', 'Studio-class indoor cycle with magnetic resistance and LCD monitor.', 'cardio', 'in-use', 'SB-002', 'Cardio Zone'),
    ('Rowing Machine', 'Air-resistance rowing ergometer with split-time display.', 'cardio', 'available', 'RW-001', 'Cardio Zone'),
    ('Elliptical #1', 'Cross-trainer elliptical with 20 resistance levels and moving handlebars.', 'cardio', 'maintenance', 'EL-001', 'Cardio Zone'),
    ('Squat Rack #1', 'Heavy-duty power rack rated to 400 kg with adjustable safety bars.', 'strength', 'available', 'SR-001', 'Strength Zone'),
    ('Squat Rack #2', 'Heavy-duty power rack rated to 400 kg with adjustable safety bars.', 'strength', 'in-use', 'SR-002', 'Strength Zone'),
    ('Flat Bench #1', 'Olympic flat bench press with 300 kg capacity.', 'strength', 'available', 'FB-001', 'Strength Zone'),
    ('Cable Machine', 'Dual-pulley functional trainer with 200 cable attachment points.', 'strength', 'available', 'CM-001', 'Strength Zone'),
    ('Leg Press', '45 degree leg press machine with 500 kg capacity and adjustable back rest.', 'strength', 'maintenance', 'LP-001', 'Strength Zone'),
    ('Kettlebell Set', 'Full cast-iron kettlebell rack from 4 kg to 48 kg.', 'functional', 'available', 'KB-001', 'Functional Zone'),
    ('Battle Ropes', 'Heavy-duty 15 m battle ropes anchored to the wall.', 'functional', 'in-use', 'BR-001', 'Functional Zone'),
    ('TRX Suspension', 'Ceiling-mounted TRX system with 4 anchor points.', 'functional', 'available', 'TRX-001', 'Functional Zone'),
    ('Foam Roller Station', 'Recovery station with multiple foam rollers and mobility tools.', 'recovery', 'available', 'FR-001', 'Recovery Zone'),
    ('Massage Gun', 'Percussive therapy device available at the recovery desk.', 'recovery', 'in-use', 'MG-001', 'Recovery Zone'),
    ('Stretch Table', 'Adjustable table for assisted stretching and mobility drills.', 'recovery', 'maintenance', 'ST-001', 'Recovery Zone');

-- ============================================================
--  NEW TABLES DEFINITION
-- ============================================================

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
--  NEW SEED DATA
-- ============================================================

-- Seed class reviews (membro = 3, sofia = 5)
INSERT OR IGNORE INTO ClassReviews (class_id, member_id, rating, comment) VALUES
    (1, 3, 5, 'Yoga flow was absolutely amazing. Ana is extremely mindful of form and recovery!'),
    (8, 3, 4, 'Intense strength circuit. Hard work, but feels great!'),
    (2, 5, 5, 'Iron foundations is a must-attend class if you want to lift with proper technique.');

-- Seed physical assessments
INSERT OR IGNORE INTO PhysicalAssessments (member_id, trainer_id, assessment_date, weight, body_fat_percent, muscle_mass, height, notes) VALUES
    (3, 2, '2026-03-01', 82.0, 19.5, 34.2, 180.0, 'Starting assessment. Good base, needs to focus on conditioning.'),
    (3, 2, '2026-04-01', 80.5, 18.2, 34.8, 180.0, 'Great progress. Body fat is down, strength levels are up.'),
    (3, 2, '2026-05-01', 79.2, 17.1, 35.4, 180.0, 'Excellent body recomposition. Keep up the progressive overload!'),
    (5, 2, '2026-05-10', 65.0, 22.0, 24.5, 168.0, 'Initial assessment. Targets: increase upper body strength and core stability.');

-- Seed private bookings
INSERT OR IGNORE INTO PrivateBookings (member_id, trainer_id, booking_date, booking_time, status, notes) VALUES
    (3, 2, '2026-05-25', '10:00', 'confirmed', 'Focus on deadlift technique.'),
    (3, 2, '2026-05-26', '14:00', 'pending', 'Conditioning session.');

