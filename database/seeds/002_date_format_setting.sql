INSERT INTO settings (key, value, type)
VALUES ('date_format', 'd M Y', 'string')
ON CONFLICT (key) DO NOTHING;
