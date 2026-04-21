CREATE DATABASE IF NOT EXISTS canteen_db;
USE canteen_db;

DROP TABLE IF EXISTS inventory;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS food_items;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS staff;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    admin_code VARCHAR(40) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    department VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    department VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE food_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(80) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT '',
    is_available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Preparing','Completed') NOT NULL DEFAULT 'Pending',
    qr_code VARCHAR(255) NOT NULL,
    estimated_time INT NOT NULL DEFAULT 0,
    timeslot VARCHAR(30) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE CASCADE
);

CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status ENUM('Pending','Paid','Failed') NOT NULL DEFAULT 'Paid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    food_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE CASCADE
);

CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    food_id INT NOT NULL UNIQUE,
    quantity INT NOT NULL DEFAULT 0,
    FOREIGN KEY (food_id) REFERENCES food_items(id) ON DELETE CASCADE
);

INSERT INTO admins (name, email, password, admin_code) VALUES
('Admin User', 'admin@uni.com', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.', 'ADM001');

INSERT INTO staff (name, email, password, department) VALUES
('Staff One', 'staff1@uni.com', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.', 'Operations'),
('Staff Two', 'staff2@uni.com', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.', 'Kitchen');

INSERT INTO students (student_id, name, email, department, password) VALUES
('STU001', 'Alice', 'alice@student.com', 'Computer Science', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU002', 'Bob', 'bob@student.com', 'Electronics', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU003', 'Charlie', 'charlie@student.com', 'Mechanical', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU004', 'Diana', 'diana@student.com', 'Civil', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU005', 'Ethan', 'ethan@student.com', 'Information Tech', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU006', 'Farah', 'farah@student.com', 'Biotechnology', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.'),
('STU007', 'George', 'george@student.com', 'Physics', '$2y$10$P0Q2e3Iri4fQvD9XrY3TWOmuD.rwA3D6j6h6pdS4sUf9l3d9Kvyh.');

INSERT INTO food_items (name, price, category, stock, image, is_available) VALUES
('Chicken Biryani', 120.00, 'Main Course', 35, 'https://images.unsplash.com/photo-1589302168068-964664d93dc0?w=400', 1),
('Veg Pulao', 90.00, 'Main Course', 40, 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=400', 1),
('Paneer Butter Masala', 110.00, 'Main Course', 30, 'https://images.unsplash.com/photo-1631452180519-c014fe946bc7?w=400', 1),
('Masala Dosa', 70.00, 'Breakfast', 25, 'https://images.unsplash.com/photo-1668236543090-82eba5ee5976?w=400', 1),
('Idli Sambar', 50.00, 'Breakfast', 45, 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?w=400', 1),
('Poha', 45.00, 'Breakfast', 35, 'https://images.unsplash.com/photo-1627308595229-7830a5c91f9f?w=400', 1),
('Veg Sandwich', 60.00, 'Snacks', 50, 'https://images.unsplash.com/photo-1528736235302-52922df5c122?w=400', 1),
('French Fries', 55.00, 'Snacks', 60, 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400', 1),
('Samosa (2 pcs)', 30.00, 'Snacks', 100, 'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=400', 1),
('Aloo Paratha', 65.00, 'Breakfast', 28, 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?w=400', 1),
('Rajma Chawal', 95.00, 'Main Course', 26, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=400', 1),
('Chole Bhature', 85.00, 'Main Course', 30, 'https://images.unsplash.com/photo-1626132647523-66a6f9f8c5f1?w=400', 1),
('Cold Coffee', 40.00, 'Beverage', 80, 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=400', 1),
('Lassi', 35.00, 'Beverage', 65, 'https://images.unsplash.com/photo-1626200419199-391ae4be7a41?w=400', 1),
('Lemon Juice', 25.00, 'Beverage', 70, 'https://images.unsplash.com/photo-1621263764928-df1444c5e859?w=400', 1),
('Chocolate Cake Slice', 55.00, 'Dessert', 20, 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=400', 1),
('Fruit Salad', 50.00, 'Dessert', 24, 'https://images.unsplash.com/photo-1564093497595-593b96d80180?w=400', 1),
('Ice Cream Cup', 45.00, 'Dessert', 40, 'https://images.unsplash.com/photo-1563805042-7684c019e1cb?w=400', 1),
('Noodles', 80.00, 'Main Course', 32, 'https://images.unsplash.com/photo-1555126634-323283e090fa?w=400', 1),
('Momos', 75.00, 'Snacks', 34, 'https://images.unsplash.com/photo-1625944524162-a8f46f9d2cf6?w=400', 1);

INSERT INTO inventory (food_id, quantity)
SELECT id, stock FROM food_items;

INSERT INTO orders (student_id, total_price, status, qr_code, estimated_time, timeslot, created_at) VALUES
(1, 180.00, 'Preparing', 'QR-ORD-1001-A1B2', 10, '12:30', NOW() - INTERVAL 2 HOUR),
(2, 95.00, 'Pending', 'QR-ORD-1002-C3D4', 15, '13:00', NOW() - INTERVAL 90 MINUTE),
(3, 130.00, 'Completed', 'QR-ORD-1003-E5F6', 0, '11:45', NOW() - INTERVAL 1 DAY),
(4, 115.00, 'Pending', 'QR-ORD-1004-G7H8', 20, '14:00', NOW() - INTERVAL 20 MINUTE);

INSERT INTO order_items (order_id, food_id, quantity, price) VALUES
(1, 1, 1, 120.00),
(1, 13, 1, 40.00),
(1, 9, 1, 20.00),
(2, 11, 1, 95.00),
(3, 4, 1, 70.00),
(3, 14, 1, 35.00),
(3, 9, 1, 25.00),
(4, 3, 1, 110.00),
(4, 15, 1, 25.00);

INSERT INTO payments (order_id, amount, payment_method, status) VALUES
(1, 180.00, 'UPI', 'Paid'),
(2, 95.00, 'Cash', 'Paid'),
(3, 130.00, 'Card', 'Paid'),
(4, 115.00, 'UPI', 'Paid');

INSERT INTO feedback (student_id, food_id, rating, comment) VALUES
(1, 1, 5, 'Very tasty and fresh.'),
(2, 11, 4, 'Good meal, nice quantity.'),
(3, 4, 4, 'Crispy dosa, liked it.'),
(4, 3, 5, 'Paneer quality is excellent.');

-- Demo login passwords:
-- Student/Staff password: 123456
-- Admin email: admin@uni.com
-- Admin system password: admin@123
