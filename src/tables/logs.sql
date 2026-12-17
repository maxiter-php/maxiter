-- Create the log table (used by app/models/LogModel.php)
CREATE TABLE log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert data into the log table
INSERT INTO log (description) VALUES
('User johndoe logged in successfully'),
('User janedoe attempted to access restricted area'),
('User alice updated profile information'),
('User bob logged out');
