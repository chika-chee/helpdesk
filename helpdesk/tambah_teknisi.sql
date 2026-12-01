USE helpdesk_sarpras;

INSERT INTO users (nama_lengkap, username, password, role) VALUES
('Andi Teknisi', 'teknisi2', '$2b$10$quoIvnhaZQ5Rl6b0ZVSlZuRw0V458x9FumdH7ftl0qZbzwCW.NAem', 'teknisi'),
('Rudi Teknisi', 'teknisi3', '$2b$10$CnXVHyvf8803wmkY7GDYl.s3JRmnyiOTgWBq9F5r55tV6SuGvIYFO', 'teknisi'),
('Joko Teknisi', 'teknisi4', '$2b$10$2UdACQ3r6sh8oWtHklaDi..cMZpgwc00EScOQtaNFA5Y8pnjCuoGy', 'teknisi');

SELECT id_user, nama_lengkap, username, role FROM users WHERE role = 'teknisi';