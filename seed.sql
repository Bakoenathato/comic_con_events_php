USE comic_con_event_booking;

-- Seed Users (Password for all accounts: "password")
INSERT INTO users (username, password_hash) VALUES
('alice', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('bob', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('charlie', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Seed Sample Events
INSERT INTO events (title, description, event_date, capacity) VALUES
('Opening Keynote & Panel', 'Main hall kickoff session with special guests.', '2026-12-05 10:00:00', 2),
('Indie Creator Workshop', 'Hands-on session covering design and publishing.', '2026-12-05 14:00:00', 5),
('After-Hours Trivia Night', 'Team trivia and networking in the lounge.', '2026-12-05 19:30:00', 10);

-- Optional: Pre-seed one registration for Alice
INSERT INTO registrations (user_id, event_id) VALUES (1, 1);
