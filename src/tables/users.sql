-- Create the users table (used by the example in app/controllers/UsersController.php)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    cpf VARCHAR(11) UNIQUE,
    role VARCHAR(50) NOT NULL DEFAULT 'user',
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone_number VARCHAR(15),
    address VARCHAR(255),
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    country VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Example users for development only: johndoe/password123, janedoe/mypassword, alice/alicepassword, bob/bobpassword
-- Passwords are created with TreatModel::hash()
INSERT INTO users (username, password, email, first_name, last_name, phone_number, address, city, state, zip_code, country, cpf, role) VALUES
('johndoe', '$2y$10$JaEu5kd0YJPw/RtvB1hgu.7tY5BUzEy9kOCTnz62frk3UqBMHmm..', 'johndoe@example.com', 'John', 'Doe', '1234567890', '123 Main St', 'Anytown', 'Anystate', '12345', 'USA', '11111111111', 'admin'),
('janedoe', '$2y$10$jguWcEOaWUf1DX2VkYdw8eJtgXJk95GyyuwX4JuIVxRLBxpfceFby', 'janedoe@example.com', 'Jane', 'Doe', '0987654321', '456 Elm St', 'Othertown', 'Otherstate', '54321', 'USA', '22222222222', 'user'),
('alice', '$2y$10$A4NVzJ79SBE3851ORKwYXuXAHd9vyroKaop9bbcLQ0iMLpXjgpjym', 'alice@example.com', 'Alice', 'Smith', '1112223333', '789 Maple Ave', 'Sometown', 'Somestate', '67890', 'USA', '33333333333', 'user'),
('bob', '$2y$10$QS/ZAIuMW43qYXbrDaEF4e8s3Z9LBcY6rRg13ezpuDBsXPdq457Cm', 'bob@example.com', 'Bob', 'Johnson', '4445556666', '321 Oak St', 'Differenttown', 'Differentstate', '09876', 'USA', '44444444444', 'user');
