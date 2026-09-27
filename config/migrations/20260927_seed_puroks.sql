-- Select your existing iBHIMS database and install the monthly report tables first.
-- Add the six confirmed puroks without changing existing IDs or BHW assignments.
INSERT INTO report_puroks (purok_name) VALUES
('Centro'),
('Sineguelas'),
('Ramirez'),
('Maligaya West'),
('Maligaya East'),
('Hilltop')
ON DUPLICATE KEY UPDATE purok_id = purok_id;
