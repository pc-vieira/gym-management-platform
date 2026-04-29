-- ============================================================
--  LTW GYM — SQLite Database Schema
--  Week 10 — Final Schema
-- ============================================================

PRAGMA foreign_keys = ON;

-- ─── USERS ───────────────────────────────────────────────────
-- role: 'member' | 'trainer' | 'admin'
CREATE TABLE IF NOT EXISTS Users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    full_name     TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'member'
                          CHECK(role IN ('member','trainer','admin')),
    photo         TEXT    DEFAULT NULL,       -- relative path to uploaded photo
    is_active     INTEGER NOT NULL DEFAULT 1, -- 0 = deactivated by admin
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ─── TRAINER PROFILES ────────────────────────────────────────
-- One-to-one extension of Users for trainers
CREATE TABLE IF NOT EXISTS TrainerProfiles (
    trainer_id       INTEGER PRIMARY KEY REFERENCES Users(id) ON DELETE CASCADE,
    bio              TEXT    DEFAULT NULL,
    specializations  TEXT    DEFAULT NULL,   -- comma-separated or JSON string
    certifications   TEXT    DEFAULT NULL
);

-- ─── MEMBERSHIP PLANS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS MembershipPlans (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL UNIQUE,     -- e.g. 'Starter', 'Pro Member', 'Elite Club'
    price       REAL    NOT NULL,
    description TEXT    DEFAULT NULL,
    features    TEXT    DEFAULT NULL         -- JSON array of feature strings
);

-- ─── MEMBER SUBSCRIPTIONS ────────────────────────────────────
CREATE TABLE IF NOT EXISTS MemberSubscriptions (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id  INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    plan_id    INTEGER NOT NULL REFERENCES MembershipPlans(id),
    start_date TEXT    NOT NULL DEFAULT (date('now')),
    end_date   TEXT    DEFAULT NULL,
    is_active  INTEGER NOT NULL DEFAULT 1
);

-- ─── FITNESS CLASSES ─────────────────────────────────────────
-- category: 'mobility' | 'strength' | 'cardio' | 'functional'
-- level:    'beginner' | 'intermediate' | 'advanced'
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
    start_time   TEXT    NOT NULL,           -- HH:MM (24h)
    duration_min INTEGER NOT NULL DEFAULT 60,
    capacity     INTEGER NOT NULL DEFAULT 20,
    is_active    INTEGER NOT NULL DEFAULT 1
);

-- ─── CLASS ENROLLMENTS ───────────────────────────────────────
-- status: 'enrolled' | 'waitlist' | 'cancelled'
CREATE TABLE IF NOT EXISTS ClassEnrollments (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id   INTEGER NOT NULL REFERENCES Classes(id) ON DELETE CASCADE,
    member_id  INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    status     TEXT    NOT NULL DEFAULT 'enrolled'
                       CHECK(status IN ('enrolled','waitlist','cancelled')),
    enrolled_at TEXT   NOT NULL DEFAULT (datetime('now')),
    UNIQUE(class_id, member_id)
);

-- ─── CLASS REVIEWS ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ClassReviews (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    class_id   INTEGER NOT NULL REFERENCES Classes(id) ON DELETE CASCADE,
    member_id  INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    rating     INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5),
    comment    TEXT    DEFAULT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE(class_id, member_id)   -- one review per member per class
);

-- ─── EQUIPMENT ───────────────────────────────────────────────
-- category: 'cardio' | 'strength' | 'functional' | 'recovery'
-- status:   'available' | 'in-use' | 'maintenance'
CREATE TABLE IF NOT EXISTS Equipment (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    description TEXT    DEFAULT NULL,
    category    TEXT    NOT NULL
                        CHECK(category IN ('cardio','strength','functional','recovery')),
    status      TEXT    NOT NULL DEFAULT 'available'
                        CHECK(status IN ('available','in-use','maintenance')),
    equipment_code TEXT NOT NULL UNIQUE,     -- e.g. 'TM-001'
    zone        TEXT    DEFAULT NULL         -- e.g. 'Cardio Zone'
);

-- ─── EQUIPMENT RESERVATIONS ──────────────────────────────────
-- status: 'pending' | 'active' | 'completed' | 'cancelled'
CREATE TABLE IF NOT EXISTS EquipmentReservations (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    equipment_id INTEGER NOT NULL REFERENCES Equipment(id) ON DELETE CASCADE,
    member_id    INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    reserved_date TEXT   NOT NULL,           -- YYYY-MM-DD
    start_time   TEXT    NOT NULL,           -- HH:MM
    end_time     TEXT    NOT NULL,           -- HH:MM
    status       TEXT    NOT NULL DEFAULT 'pending'
                         CHECK(status IN ('pending','active','completed','cancelled')),
    created_at   TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ─── PERSONAL TRAINING SESSIONS ──────────────────────────────
-- status: 'pending' | 'confirmed' | 'completed' | 'cancelled'
CREATE TABLE IF NOT EXISTS PTSessions (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    trainer_id   INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    member_id    INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    session_date TEXT    NOT NULL,           -- YYYY-MM-DD
    start_time   TEXT    NOT NULL,           -- HH:MM
    duration_min INTEGER NOT NULL DEFAULT 60,
    status       TEXT    NOT NULL DEFAULT 'pending'
                         CHECK(status IN ('pending','confirmed','completed','cancelled')),
    notes        TEXT    DEFAULT NULL,
    created_at   TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ─── NOTIFICATIONS ───────────────────────────────────────────
-- type: 'class_reminder' | 'booking_confirmed' | 'waitlist' | 'general'
CREATE TABLE IF NOT EXISTS Notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES Users(id) ON DELETE CASCADE,
    type       TEXT    NOT NULL DEFAULT 'general',
    title      TEXT    NOT NULL,
    message    TEXT    NOT NULL,
    is_read    INTEGER NOT NULL DEFAULT 0,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- ─── CSRF TOKENS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS CsrfTokens (
    token      TEXT    PRIMARY KEY,
    user_id    INTEGER REFERENCES Users(id) ON DELETE CASCADE,
    expires_at TEXT    NOT NULL
);

-- ============================================================
--  SEED DATA
-- ============================================================

-- Membership plans
INSERT OR IGNORE INTO MembershipPlans (name, price, description, features) VALUES
    ('Starter',    39.00, 'Perfect for those just getting started.',
     '["Basic Equipment Access","Standard Group Classes","Locker Room Access"]'),
    ('Pro Member', 59.00, 'The most popular choice for serious gym-goers.',
     '["All Starter Benefits","Advanced Workshop Access","Personalised Goals Track"]'),
    ('Elite Club', 99.00, 'Unlimited access and premium perks.',
     '["Unlimited Access 24/7","Private Coaching Sessions","Premium Wellness Suite"]');

-- Admin account  (password: admin1234)
-- Hash generated with password_hash('12345678', PASSWORD_DEFAULT)
INSERT OR IGNORE INTO Users (username, email, password_hash, full_name, role) VALUES
    ('admin', 'admin@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Gym Admin', 'admin'),
    ('treinador',  'treinador@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Treinador Teste', 'trainer'),
    ('membro',  'membro@ltwgym.com',
     '$2y$10$ptV7b88d7.Rz..xe2yCKm.gGRUhBbrWNbx.8oZoWZF6I8xT8VFB.S',
     'Membro Teste', 'member');

-- Trainer profiles
INSERT OR IGNORE INTO TrainerProfiles (trainer_id, bio, specializations, certifications) VALUES
    (2, 'Treinador dedicado com foco em alta performance.',
       'Powerlifting,Strength & Conditioning',
       'ISSA Certified,CPR/AED');

-- Classes
INSERT OR IGNORE INTO Classes (name, description, category, level, trainer_id, day_of_week, start_time, duration_min, capacity) VALUES
    ('Yoga Flow',        'Enhance your range of motion and mental focus in this guided session.',
     'mobility',  'beginner',     2, 'mon', '07:30', 60, 15),
    ('Iron Foundations', 'Master the fundamental barbell movements with professional supervision.',
     'strength',  'advanced',     2, 'wed', '12:00', 75, 10),
    ('Metcon Blast',     'High-energy conditioning designed to push your cardiovascular limits.',
     'cardio',    'advanced',     2, 'fri', '18:00', 45, 20),
    ('Pilates Core',     'Low-impact core strengthening for all levels.',
     'mobility',  'beginner',     2, 'tue', '09:00', 60, 12),
    ('Kettlebell HIIT',  'Explosive full-body session combining kettlebell drills and conditioning.',
     'functional','intermediate', 2, 'thu', '17:30', 50, 16);

-- Equipment
INSERT OR IGNORE INTO Equipment (name, description, category, status, equipment_code, zone) VALUES
    ('Treadmill #1',   'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.',   'cardio',    'available',   'TM-001',  'Cardio Zone'),
    ('Treadmill #2',   'Commercial-grade treadmill with incline control up to 15% and speed up to 20 km/h.',   'cardio',    'in-use',      'TM-002',  'Cardio Zone'),
    ('Spin Bike #1',   'Studio-class indoor cycle with magnetic resistance and LCD monitor.',                   'cardio',    'available',   'SB-001',  'Cardio Zone'),
    ('Spin Bike #2',   'Studio-class indoor cycle with magnetic resistance and LCD monitor.',                   'cardio',    'in-use',      'SB-002',  'Cardio Zone'),
    ('Rowing Machine', 'Air-resistance rowing ergometer with split-time display.',                              'cardio',    'available',   'RW-001',  'Cardio Zone'),
    ('Elliptical #1',  'Cross-trainer elliptical with 20 resistance levels and moving handlebars.',             'cardio',    'maintenance', 'EL-001',  'Cardio Zone'),
    ('Squat Rack #1',  'Heavy-duty power rack rated to 400 kg with adjustable safety bars.',                   'strength',  'available',   'SR-001',  'Strength Zone'),
    ('Squat Rack #2',  'Heavy-duty power rack rated to 400 kg with adjustable safety bars.',                   'strength',  'in-use',      'SR-002',  'Strength Zone'),
    ('Flat Bench #1',  'Olympic flat bench press with 300 kg capacity.',                                       'strength',  'available',   'FB-001',  'Strength Zone'),
    ('Cable Machine',  'Dual-pulley functional trainer with 200 cable attachment points.',                     'strength',  'available',   'CM-001',  'Strength Zone'),
    ('Leg Press',      '45° leg press machine with 500 kg capacity and adjustable back rest.',                 'strength',  'maintenance', 'LP-001',  'Strength Zone'),
    ('Kettlebell Set', 'Full cast-iron kettlebell rack from 4 kg to 48 kg.',                                   'functional','available',   'KB-001',  'Functional Zone'),
    ('Battle Ropes',   'Heavy-duty 15 m battle ropes anchored to the wall.',                                   'functional','in-use',      'BR-001',  'Functional Zone'),
    ('TRX Suspension', 'Ceiling-mounted TRX system with 4 anchor points.',                                    'functional','available',   'TRX-001', 'Functional Zone');
