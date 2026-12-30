-- Cloudflare D1 (SQLite) Schema and Seed Data for Theme Park Ticketing System

CREATE TABLE IF NOT EXISTS pricing (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  ride_id TEXT NOT NULL,
  adult_price REAL NOT NULL,
  child_price REAL NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO pricing (id, name, ride_id, adult_price, child_price, date_created) VALUES
(1, 'Entrance', '0', 100, 80, '2020-11-30 09:27:45'),
(2, 'Ride All U Can', 'all', 500, 400, '2020-11-30 09:29:14'),
(3, 'Ride Ticket', '1', 150, 130, '2020-11-30 09:30:44'),
(4, 'Ride Ticket', '2', 150, 130, '2020-11-30 09:31:03');

CREATE TABLE IF NOT EXISTS rides (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ride TEXT NOT NULL,
  description TEXT NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO rides (id, ride, description, date_created) VALUES
(1, 'Ride 1', 'Sample Ride 1', '2020-11-30 09:03:47'),
(2, 'Ride 2', 'Sample Ride 2', '2020-11-30 09:04:16');

CREATE TABLE IF NOT EXISTS system_settings (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  contact TEXT NOT NULL,
  address TEXT NOT NULL,
  cover_img TEXT NOT NULL DEFAULT ''
);

INSERT OR IGNORE INTO system_settings (id, name, email, contact, address, cover_img) VALUES
(1, 'Theme Park Ticketing System', 'info@sample.comm', '+6948 8542 623', '2102  Caldwell Road, Rochester, New York, 14608', '');

CREATE TABLE IF NOT EXISTS ticket_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ticket_no TEXT NOT NULL,
  ride_id TEXT NOT NULL,
  type INTEGER NOT NULL,
  ticket_id INTEGER NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO ticket_items (id, ticket_no, ride_id, type, ticket_id, date_created) VALUES
(24, '464281140265', 'all', 2, 1, '2020-11-30 11:13:40'),
(25, '923853725245', 'all', 2, 1, '2020-11-30 11:13:40'),
(26, '745910660254', 'all', 2, 1, '2020-11-30 11:13:40'),
(27, '112398007983', '0', 2, 2, '2020-11-30 11:14:57'),
(28, '694424283587', '0', 2, 2, '2020-11-30 11:14:57'),
(29, '881923647970', '0', 2, 2, '2020-11-30 11:14:57'),
(30, '295200337001', '0', 2, 2, '2020-11-30 11:14:57'),
(31, '634386703173', '0', 2, 2, '2020-11-30 11:14:57'),
(32, '288052419703', '0', 2, 2, '2020-11-30 11:14:57'),
(33, '717927139551', '0', 2, 2, '2020-11-30 11:14:57'),
(34, '338361442836', '0', 2, 2, '2020-11-30 11:14:57'),
(35, '118710645494', '0', 2, 2, '2020-11-30 11:14:57'),
(36, '764495422944', '0', 2, 2, '2020-11-30 11:14:57'),
(37, '189977891424', '0', 2, 2, '2020-11-30 11:14:57'),
(38, '409072780821', '0', 2, 2, '2020-11-30 11:14:57'),
(39, '311889863954', '0', 2, 2, '2020-11-30 11:14:57'),
(40, '107156954800', '0', 2, 2, '2020-11-30 11:14:57'),
(41, '484347209065', '0', 2, 2, '2020-11-30 11:14:57'),
(42, '638469245972', '0', 2, 2, '2020-11-30 11:14:57'),
(43, '884095884722', '0', 2, 2, '2020-11-30 11:14:57'),
(44, '305644172130', '0', 2, 2, '2020-11-30 11:14:57'),
(45, '122929510520', '0', 2, 2, '2020-11-30 11:14:57'),
(46, '553555894924', '0', 2, 2, '2020-11-30 11:14:57'),
(49, '855647843645', 'all', 1, 3, '2020-11-30 13:03:55'),
(50, '524460479419', 'all', 1, 3, '2020-11-30 13:03:55'),
(51, '275259836175', 'all', 2, 3, '2020-11-30 13:03:55');

CREATE TABLE IF NOT EXISTS ticket_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  no_adult INTEGER NOT NULL,
  no_child INTEGER NOT NULL,
  adult_price REAL NOT NULL,
  child_price REAL NOT NULL,
  pricing_id INTEGER NOT NULL,
  amount REAL NOT NULL,
  tendered REAL NOT NULL,
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO ticket_list (id, name, no_adult, no_child, adult_price, child_price, pricing_id, amount, tendered, date_created) VALUES
(1, 'John Smith', 5, 3, 500, 400, 2, 3700, 4000, '2020-11-30 11:03:27'),
(2, 'George Wilson', 10, 20, 100, 80, 1, 2600, 3000, '2020-11-30 11:03:56'),
(3, 'Claire Blake', 2, 1, 500, 400, 2, 1400, 2000, '2020-11-30 13:02:39');

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  lastname TEXT NOT NULL,
  email TEXT NOT NULL,
  password TEXT NOT NULL,
  type INTEGER NOT NULL DEFAULT 2,
  date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

INSERT OR IGNORE INTO users (id, firstname, lastname, email, password, type, date_created) VALUES
(1, 'Administrator', '', 'admin@admin.com', '0192023a7bbd73250516f069df18b500', 1, '2020-11-26 10:57:04'),
(2, 'John', 'Smith', 'jsmith@sample.com', '1254737c076cf867dc53d60a0364f38e', 2, '2020-11-30 12:00:11');
