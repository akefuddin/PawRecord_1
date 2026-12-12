-- PawRecord: fresh install (creates the database and every table)
CREATE DATABASE IF NOT EXISTS pawrecord;
USE pawrecord;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('owner','admin') NOT NULL DEFAULT 'owner'
);
CREATE TABLE pets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(50) NOT NULL,
  breed VARCHAR(100),
  dob DATE,
  FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE vaccinations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pet_id INT NOT NULL,
  vaccine_name VARCHAR(100) NOT NULL,
  date_given DATE NOT NULL,
  next_due DATE,
  FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE
);
CREATE TABLE services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  fee DECIMAL(8,2) NOT NULL,
  avg_minutes INT NOT NULL
);
INSERT INTO services (name, fee, avg_minutes) VALUES
  ('General Checkup', 500, 20), ('Vaccination', 300, 15),
  ('Dental Care', 800, 30), ('Minor Surgery', 2500, 60),
  ('Deworming', 250, 10), ('X-Ray / Scan', 1200, 30),
  ('Health Certificate', 400, 15), ('Emergency Visit', 1000, 30);
CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pet_id INT NOT NULL,
  service_id INT NOT NULL,
  appt_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  fee DECIMAL(8,2) NOT NULL,
  status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
  payment_status ENUM('unpaid','verifying','paid','refunded') NOT NULL DEFAULT 'unpaid',
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id)
);
CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL,
  type ENUM('payment','refund') NOT NULL,
  method VARCHAR(20) NOT NULL,
  amount DECIMAL(8,2) NOT NULL,
  reference VARCHAR(30) NOT NULL,
  status ENUM('done','pending') NOT NULL DEFAULT 'done',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
);
