
-- Smart Traffic Management System Database Schema
-- Create Database
CREATE DATABASE IF NOT EXISTS traffic_management;
USE traffic_management;

-- Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'operator', 'viewer') DEFAULT 'viewer',
    profile_image VARCHAR(255),
    department VARCHAR(100),
    bio TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    timezone VARCHAR(50) DEFAULT 'UTC',
    notifications_enabled BOOLEAN DEFAULT TRUE,
    email_notifications BOOLEAN DEFAULT TRUE
);

-- User Activity Logs Table
CREATE TABLE IF NOT EXISTS user_activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    activity_type ENUM('login', 'logout', 'view_page', 'create', 'update', 'delete', 'export', 'search') NOT NULL,
    activity_description TEXT,
    page_url VARCHAR(255),
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_activity (user_id, created_at),
    INDEX idx_activity_type (activity_type)
);

-- User Sessions Table
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_user_sessions (user_id, is_active)
);

-- User Preferences Table
CREATE TABLE IF NOT EXISTS user_preferences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE NOT NULL,
    theme ENUM('dark', 'light', 'auto') DEFAULT 'dark',
    language VARCHAR(10) DEFAULT 'en',
    map_type ENUM('roadmap', 'satellite', 'hybrid', 'terrain') DEFAULT 'roadmap',
    default_zoom INT DEFAULT 13,
    auto_refresh BOOLEAN DEFAULT TRUE,
    refresh_interval INT DEFAULT 30,
    show_tutorials BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- User Saved Locations Table
CREATE TABLE IF NOT EXISTS user_saved_locations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    location_name VARCHAR(100) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_locations (user_id)
);

-- Intersections Table
CREATE TABLE IF NOT EXISTS intersections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    address VARCHAR(255),
    status ENUM('online', 'offline', 'maintenance') DEFAULT 'online',
    priority_level INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Traffic Sensors Table
CREATE TABLE IF NOT EXISTS traffic_sensors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    intersection_id INT NOT NULL,
    sensor_type ENUM('vehicle_count', 'speed', 'occupancy', 'pedestrian') NOT NULL,
    direction ENUM('north', 'south', 'east', 'west') NOT NULL,
    current_reading DECIMAL(10, 2),
    status ENUM('active', 'inactive', 'error') DEFAULT 'active',
    last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (intersection_id) REFERENCES intersections(id) ON DELETE CASCADE
);

-- Traffic Lights Table
CREATE TABLE IF NOT EXISTS traffic_lights (
    id INT PRIMARY KEY AUTO_INCREMENT,
    intersection_id INT NOT NULL,
    direction ENUM('north', 'south', 'east', 'west') NOT NULL,
    current_state ENUM('red', 'yellow', 'green') DEFAULT 'red',
    duration INT DEFAULT 30,
    sequence_order INT DEFAULT 1,
    last_change TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (intersection_id) REFERENCES intersections(id) ON DELETE CASCADE
);

-- Traffic Incidents Table
CREATE TABLE IF NOT EXISTS traffic_incidents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    intersection_id INT,
    incident_type ENUM('accident', 'roadwork', 'congestion', 'weather', 'other') NOT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    description TEXT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    reported_by INT,
    status ENUM('active', 'resolved', 'investigating') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    FOREIGN KEY (intersection_id) REFERENCES intersections(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Congestion Data Table
CREATE TABLE IF NOT EXISTS congestion_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    intersection_id INT NOT NULL,
    congestion_level ENUM('low', 'moderate', 'high', 'severe') DEFAULT 'low',
    vehicle_count INT DEFAULT 0,
    average_speed DECIMAL(5, 2),
    wait_time INT DEFAULT 0,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (intersection_id) REFERENCES intersections(id) ON DELETE CASCADE,
    INDEX idx_timestamp (timestamp),
    INDEX idx_intersection (intersection_id)
);

-- Traffic Analytics Table
CREATE TABLE IF NOT EXISTS traffic_analytics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    intersection_id INT NOT NULL,
    date DATE NOT NULL,
    hour INT NOT NULL,
    total_vehicles INT DEFAULT 0,
    avg_speed DECIMAL(5, 2),
    peak_congestion ENUM('low', 'moderate', 'high', 'severe'),
    incidents_count INT DEFAULT 0,
    FOREIGN KEY (intersection_id) REFERENCES intersections(id) ON DELETE CASCADE,
    UNIQUE KEY unique_analytics (intersection_id, date, hour)
);

-- Route Optimization Table
CREATE TABLE IF NOT EXISTS route_suggestions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    start_intersection_id INT NOT NULL,
    end_intersection_id INT NOT NULL,
    suggested_route JSON,
    estimated_time INT,
    distance DECIMAL(10, 2),
    congestion_score DECIMAL(5, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (start_intersection_id) REFERENCES intersections(id) ON DELETE CASCADE,
    FOREIGN KEY (end_intersection_id) REFERENCES intersections(id) ON DELETE CASCADE
);

-- Notifications Table
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'warning', 'error', 'success') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_notifications (user_id, is_read, created_at)
);

-- Insert Default Admin User (password: admin123)
INSERT INTO users (username, password, full_name, email, role, department) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@traffic.com', 'admin', 'IT & Operations');

-- Insert Default User Preferences for Admin
INSERT INTO user_preferences (user_id) VALUES (1);

-- Insert Sample Intersections
INSERT INTO intersections (name, latitude, longitude, address, priority_level) VALUES
('Main St & 1st Ave', 40.7580, -73.9855, '123 Main Street', 3),
('Broadway & 5th St', 40.7589, -73.9851, '456 Broadway', 2),
('Park Ave & Central Blvd', 40.7595, -73.9845, '789 Park Avenue', 3),
('Highway 101 & Oak St', 40.7570, -73.9860, '101 Highway Intersection', 4),
('Elm St & Maple Dr', 40.7585, -73.9840, '234 Elm Street', 2),
('River Rd & Bridge St', 40.7600, -73.9835, '567 River Road', 3);

-- Insert Sample Traffic Sensors
INSERT INTO traffic_sensors (intersection_id, sensor_type, direction, current_reading) VALUES
(1, 'vehicle_count', 'north', 45),
(1, 'vehicle_count', 'south', 52),
(1, 'vehicle_count', 'east', 38),
(1, 'vehicle_count', 'west', 41),
(2, 'vehicle_count', 'north', 62),
(2, 'vehicle_count', 'south', 58),
(2, 'speed', 'north', 35),
(2, 'speed', 'south', 42),
(3, 'vehicle_count', 'north', 71),
(3, 'vehicle_count', 'south', 68),
(3, 'vehicle_count', 'east', 55),
(3, 'vehicle_count', 'west', 49);

-- Insert Sample Traffic Lights
INSERT INTO traffic_lights (intersection_id, direction, current_state, duration, sequence_order) VALUES
(1, 'north', 'green', 45, 1),
(1, 'south', 'green', 45, 1),
(1, 'east', 'red', 45, 2),
(1, 'west', 'red', 45, 2),
(2, 'north', 'red', 30, 2),
(2, 'south', 'red', 30, 2),
(2, 'east', 'green', 30, 1),
(2, 'west', 'green', 30, 1);

-- Insert Sample Congestion Data
INSERT INTO congestion_data (intersection_id, congestion_level, vehicle_count, average_speed, wait_time) VALUES
(1, 'moderate', 176, 28.5, 45),
(2, 'high', 245, 18.2, 90),
(3, 'severe', 312, 12.8, 120),
(4, 'low', 89, 45.3, 15),
(5, 'moderate', 156, 32.1, 35),
(6, 'high', 203, 22.5, 75);

-- Insert Sample Notifications for Admin
INSERT INTO notifications (user_id, title, message, type, link) VALUES
(1, 'System Update', 'Traffic management system has been updated to version 2.0', 'info', 'dashboard.php'),
(1, 'High Congestion Alert', 'Severe congestion detected at Park Ave & Central Blvd', 'warning', 'incidents.php'),
(1, 'Welcome', 'Welcome to Smart Traffic Management System!', 'success', 'profile.php');
