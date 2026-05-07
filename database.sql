CREATE DATABASE IF NOT EXISTS mzu_faculty_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mzu_faculty_db;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS faculty (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id VARCHAR(20) UNIQUE NOT NULL,
  salutation ENUM('Dr.','Prof.','Mr.','Mrs.','Ms.','Assoc. Prof.') DEFAULT 'Dr.',
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20),
  alternate_phone VARCHAR(20),
  date_of_birth DATE,
  gender ENUM('Male','Female','Other'),
  photo VARCHAR(255),
  department_id INT,
  designation ENUM('Professor','Associate Professor','Assistant Professor','Guest Faculty','Visiting Faculty','Lecturer','Head of Department','Dean') NOT NULL,
  date_of_joining DATE,
  date_of_retirement DATE,
  employment_type ENUM('Regular','Contract','Visiting','Adjunct') DEFAULT 'Regular',
  office_room VARCHAR(50),
  website_url VARCHAR(255),
  bio TEXT,
  status ENUM('Active','On Leave','Retired','Resigned') DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS qualifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  degree VARCHAR(100) NOT NULL,
  field_of_study VARCHAR(150) NOT NULL,
  institution VARCHAR(200) NOT NULL,
  year_of_passing YEAR,
  grade_cgpa VARCHAR(20),
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS publications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  type ENUM('Journal Article','Conference Paper','Book','Book Chapter','Patent','Technical Report','Thesis') NOT NULL,
  title VARCHAR(500) NOT NULL,
  authors VARCHAR(500),
  journal_conference VARCHAR(300),
  year YEAR,
  volume VARCHAR(50),
  issue VARCHAR(50),
  pages VARCHAR(50),
  doi VARCHAR(200),
  issn_isbn VARCHAR(50),
  publisher VARCHAR(200),
  abstract TEXT,
  citation_count INT DEFAULT 0,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS research_areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  area VARCHAR(200) NOT NULL,
  type ENUM('Specialization','Research Interest') DEFAULT 'Research Interest',
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  course_code VARCHAR(30),
  course_name VARCHAR(200) NOT NULL,
  level ENUM('UG','PG','Ph.D','Diploma','Certificate') DEFAULT 'UG',
  semester VARCHAR(50),
  academic_year VARCHAR(20),
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS responsibilities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  title VARCHAR(300) NOT NULL,
  description TEXT,
  start_date DATE,
  end_date DATE,
  is_current BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS awards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  title VARCHAR(300) NOT NULL,
  awarding_body VARCHAR(200),
  year YEAR,
  description TEXT,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  title VARCHAR(400) NOT NULL,
  funding_agency VARCHAR(200),
  role ENUM('Principal Investigator','Co-PI','Investigator') DEFAULT 'Principal Investigator',
  amount DECIMAL(15,2),
  start_date DATE,
  end_date DATE,
  status ENUM('Ongoing','Completed','Submitted','Approved') DEFAULT 'Ongoing',
  description TEXT,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS experience (
  id INT AUTO_INCREMENT PRIMARY KEY,
  faculty_id INT NOT NULL,
  organization VARCHAR(200) NOT NULL,
  designation VARCHAR(150) NOT NULL,
  start_date DATE,
  end_date DATE,
  is_current BOOLEAN DEFAULT FALSE,
  description TEXT,
  FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE
);

INSERT INTO admins (email, password, name) VALUES ('admin@thoikhrus.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');
-- password is 'password'

INSERT INTO departments (name, code, description) VALUES 
('Computer Engineering', 'CE', 'Department of Computer Engineering'),
('Electronics & Communication Engineering', 'ECE', 'Department of Electronics and Communication Engineering'),
('Civil Engineering', 'CVE', 'Department of Civil Engineering'),
('Electrical Engineering', 'EE', 'Department of Electrical Engineering'),
('Information Technology', 'IT', 'Department of Information Technology');

INSERT INTO faculty (faculty_id, salutation, first_name, last_name, email, phone, department_id, designation, date_of_joining, bio, status) VALUES 
('MZU-CSE-001', 'Dr.', 'Chawngsangpuii', 'Sailo', 'sangpuii@mzu.edu.in', '9876543210', 1, 'Professor', '2010-07-15', 'Dr. Chawngsangpuii is a Professor in the Department of CSE with over 15 years of teaching and research experience. Her research focuses on Machine Learning and Distributed Systems.', 'Active'),
('MZU-CSE-002', 'Dr.', 'Vanlalmuansangi', 'Ralte', 'sangtei@mzu.edu.in', '9876543211', 1, 'Associate Professor', '2013-08-01', 'Dr. Vanlalmuansangi specializes in Artificial Intelligence and Natural Language Processing.', 'Active'),
('MZU-ECE-001', 'Prof.', 'Morrel', 'Lalnunsanga', 'morrel29@mzu.edu.in', '9876543212', 2, 'Professor', '2008-01-10', 'Prof. Morrel has extensive experience in VLSI Design and Embedded Systems.', 'Active');

-- Sample qualifications
INSERT INTO qualifications (faculty_id, degree, field_of_study, institution, year_of_passing) VALUES 
(1, 'Ph.D', 'Computer Science', 'IIT Delhi', 2009),
(1, 'M.Tech', 'Computer Science & Engineering', 'NIT Trichy', 2005),
(1, 'B.Tech', 'Computer Science & Engineering', 'Manipur University', 2003),
(2, 'Ph.D', 'Artificial Intelligence', 'IIT Bombay', 2012),
(2, 'M.Tech', 'Information Technology', 'BITS Pilani', 2008),
(3, 'Ph.D', 'VLSI Design', 'IIT Kharagpur', 2007);

-- Sample publications
INSERT INTO publications (faculty_id, type, title, authors, journal_conference, year, doi) VALUES 
(1, 'Journal Article', 'A Novel Approach to Distributed Machine Learning in Edge Computing Environments', 'Sangpuii., Sangtei., Morrel.', 'IEEE Transactions on Parallel and Distributed Systems', 2023, '10.1109/TPDS.2023.001'),
(1, 'Conference Paper', 'Federated Learning for Privacy-Preserving IoT Data Analysis', 'Morrel., Sangtei.', 'Proc. IEEE International Conference on Cloud Computing', 2022, NULL),
(2, 'Journal Article', 'Transformer-Based Models for Low-Resource Language NLP', 'Sangpuii., Morrel.', 'ACM Transactions on Asian and Low-Resource Language Processing', 2023, '10.1145/TALLIP.2023.002');

-- Sample research areas
INSERT INTO research_areas (faculty_id, area, type) VALUES 
(1, 'Machine Learning', 'Specialization'),
(1, 'Distributed Systems', 'Specialization'),
(1, 'Edge Computing', 'Research Interest'),
(1, 'Federated Learning', 'Research Interest'),
(2, 'Artificial Intelligence', 'Specialization'),
(2, 'Natural Language Processing', 'Specialization'),
(2, 'Deep Learning', 'Research Interest');

-- Sample courses
-- Sample courses
INSERT INTO courses (faculty_id, course_code, course_name, level, semester) VALUES 
(1, 'CS401', 'Machine Learning', 'UG', 'Semester 7'),
(1, 'CS501', 'Advanced Algorithms', 'PG', 'Semester 1'),
(1, 'CS301', 'Data Structures', 'UG', 'Semester 3'),
(2, 'CS402', 'Artificial Intelligence', 'UG', 'Semester 7'),
(2, 'CS502', 'Natural Language Processing', 'PG', 'Semester 2'),
(3, 'ECE301', 'VLSI Design', 'UG', 'Semester 5'),
(3, 'ECE401', 'Embedded Systems', 'UG', 'Semester 7');

-- Sample responsibilities
INSERT INTO responsibilities (faculty_id, title, description, is_current) VALUES 
(1, 'Head of Department - CE', 'Leading the CSE department academic and administrative activities', TRUE),
(1, 'NPTEL Coordinator', 'Coordinating NPTEL online courses for the department', TRUE),
(2, 'Placement Coordinator', 'Managing campus placement activities for CSE/IT students', TRUE),
(3, 'Research Coordinator', 'Coordinating research activities and projects in the ECE department', TRUE);

-- Sample awards
INSERT INTO awards (faculty_id, title, awarding_body, year, description) VALUES 
(1, 'Best Teacher Award', 'Mizoram University', 2018, 'Awarded for outstanding teaching and contributions to the university'),
(2, 'Young Scientist Award', 'Indian Science Congress', 2015, 'Awarded for research contributions in Artificial Intelligence'),
(3, 'Best Researcher Award', 'IEEE India', 2020, 'Awarded for research in VLSI Design and Embedded Systems');

-- Sample projects
INSERT INTO projects (faculty_id, title, funding_agency, role, amount, start_date, end_date, status) VALUES 
(1, 'Development of Edge Computing Framework for IoT Applications', 'DST, Govt. of India', 'Principal Investigator', 2500000.00, '2021-01-01', '2024-12-31', 'Ongoing'),
(2, 'NLP Tools for Mizo Language Processing', 'MEITY, Govt. of India', 'Principal Investigator', 1800000.00, '2020-06-01', '2023-05-31', 'Ongoing'),
(3, 'Design and Development of Low Power VLSI Circuits', 'AICTE, Govt. of India', 'Co-PI', 1200000.00, '2019-01-01', '2022-12-31', 'Completed');

-- Sample experience
INSERT INTO experience (faculty_id, organization, designation, start_date, end_date, is_current, description) VALUES 
(1, 'NIT Silchar', 'Assistant Professor', '2008-07-01', '2010-06-30', FALSE, 'Taught courses on Computer Networks and Operating Systems'),
(1, 'IIT Delhi', 'Research Scientist', '2015-01-01', '2015-06-30', FALSE, 'Worked on a research project on Distributed Systems'),
(2, 'IBM Research Lab', 'Software Engineer', '2007-01-01', '2008-12-31', FALSE, 'Developed enterprise software solutions'),
(3, 'Texas Instruments', 'Design Engineer', '2005-01-01', '2007-12-31', FALSE, 'Worked on VLSI chip design projects');