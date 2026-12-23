-- PostgreSQL / Neon compatible schema & seed data for Online Payment Hub (SPMS)

CREATE TABLE IF NOT EXISTS admin_list (
  admin_id SERIAL PRIMARY KEY,
  fullname TEXT NOT NULL,
  username VARCHAR(255) NOT NULL,
  password TEXT NOT NULL,
  type INTEGER NOT NULL DEFAULT 1,
  status INTEGER NOT NULL DEFAULT 1,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admin_list (admin_id, fullname, username, password, type, status, date_created)
VALUES (1, 'Administrator', 'admin', '0192023a7bbd73250516f069df18b500', 1, 1, '2022-02-10 07:21:51')
ON CONFLICT (admin_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('admin_list', 'admin_id'), COALESCE((SELECT MAX(admin_id) FROM admin_list), 1), true);

CREATE TABLE IF NOT EXISTS department_list (
  department_id SERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 0,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO department_list (department_id, name, status, date_created) VALUES
(1, 'Information Technology', 1, '2022-02-10 07:38:48'),
(2, 'Human Resource Dept', 1, '2022-02-10 07:39:04'),
(3, 'Marketing', 1, '2022-02-10 07:39:09'),
(4, 'Graphic Design', 1, '2022-02-10 07:39:22'),
(5, 'Engineering', 1, '2022-02-10 07:39:27')
ON CONFLICT (department_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('department_list', 'department_id'), COALESCE((SELECT MAX(department_id) FROM department_list), 1), true);

CREATE TABLE IF NOT EXISTS designation_list (
  designation_id SERIAL PRIMARY KEY,
  name TEXT NOT NULL,
  description TEXT NOT NULL DEFAULT '',
  status INTEGER NOT NULL DEFAULT 1,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO designation_list (designation_id, name, description, status, date_created) VALUES
(1, 'Sr. Software Engineer', 'Senior Software Engineer', 1, '2022-02-10 07:39:56'),
(2, 'Jr. Software Engineer', 'Junior Software Engineer', 1, '2022-02-10 07:40:07'),
(3, 'HR Manager', 'HR Manager', 1, '2022-02-10 07:40:24'),
(4, 'HR Staff', 'HR Staff', 1, '2022-02-10 07:40:35'),
(5, 'Graphic Designer', 'Graphic Designer', 1, '2022-02-10 07:40:48'),
(6, 'Content Writer', 'Content Writer', 1, '2022-02-10 07:41:00'),
(7, 'Project Manager', 'Project Manager', 1, '2022-02-10 07:41:14')
ON CONFLICT (designation_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('designation_list', 'designation_id'), COALESCE((SELECT MAX(designation_id) FROM designation_list), 1), true);

CREATE TABLE IF NOT EXISTS employee_list (
  employee_id SERIAL PRIMARY KEY,
  code VARCHAR(100) NOT NULL,
  firstname TEXT NOT NULL,
  middlename TEXT DEFAULT NULL,
  lastname TEXT NOT NULL,
  gender VARCHAR(50) NOT NULL,
  dob DATE NOT NULL,
  email TEXT NOT NULL,
  contact TEXT NOT NULL,
  address TEXT NOT NULL,
  department_id INTEGER NOT NULL,
  designation_id INTEGER NOT NULL,
  monthly_salary DOUBLE PRECISION NOT NULL,
  status SMALLINT NOT NULL DEFAULT 1,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_employee_department_id ON employee_list (department_id);
CREATE INDEX IF NOT EXISTS idx_employee_designation_id ON employee_list (designation_id);

INSERT INTO employee_list (employee_id, code, firstname, middlename, lastname, gender, dob, email, contact, address, department_id, designation_id, monthly_salary, status, date_created) VALUES
(1, '2022-0001', 'John', 'D', 'Smith', 'Male', '1997-06-23', 'jsmith@sample.com', '09123456789', 'Sample Address Only', 1, 1, 45000, 1, '2022-02-10 07:42:25'),
(2, '2022-0002', 'Claire', 'G', 'Blake', 'Female', '1995-10-14', 'cblake@sample.com', '09456789123', 'Sample Address 2', 2, 3, 35000, 1, '2022-02-10 07:54:15')
ON CONFLICT (employee_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('employee_list', 'employee_id'), COALESCE((SELECT MAX(employee_id) FROM employee_list), 1), true);

CREATE TABLE IF NOT EXISTS payroll_list (
  payroll_id SERIAL PRIMARY KEY,
  employee_id INTEGER NOT NULL,
  payroll_type SMALLINT NOT NULL DEFAULT 1,
  payroll_month VARCHAR(50) NOT NULL,
  salary DOUBLE PRECISION NOT NULL DEFAULT 0,
  present DOUBLE PRECISION NOT NULL DEFAULT 0,
  absent DOUBLE PRECISION NOT NULL DEFAULT 0,
  late_undertime DOUBLE PRECISION NOT NULL DEFAULT 0,
  late_undertime_deduction DOUBLE PRECISION NOT NULL DEFAULT 0,
  overtime DOUBLE PRECISION NOT NULL DEFAULT 0,
  overtime_amount DOUBLE PRECISION NOT NULL DEFAULT 0,
  total_earnings DOUBLE PRECISION NOT NULL DEFAULT 0,
  total_deduction DOUBLE PRECISION NOT NULL DEFAULT 0,
  taxable_income DOUBLE PRECISION NOT NULL DEFAULT 0,
  gross_income DOUBLE PRECISION NOT NULL DEFAULT 0,
  withholding_tax DOUBLE PRECISION NOT NULL DEFAULT 0,
  net_pay DOUBLE PRECISION NOT NULL DEFAULT 0,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_payroll_employee_id ON payroll_list (employee_id);

INSERT INTO payroll_list (payroll_id, employee_id, payroll_type, payroll_month, salary, present, absent, late_undertime, late_undertime_deduction, overtime, overtime_amount, total_earnings, total_deduction, taxable_income, gross_income, withholding_tax, net_pay, date_created) VALUES
(2, 1, 1, '2022-02', 45000, 11, 0, 12, 51.136, 15, 76.705, 76.705, 2330.136, 22449.605, 22526.31, 323.238, 19872.936, '2022-02-10 08:01:37')
ON CONFLICT (payroll_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('payroll_list', 'payroll_id'), COALESCE((SELECT MAX(payroll_id) FROM payroll_list), 1), true);

CREATE TABLE IF NOT EXISTS deduction_list (
  id SERIAL PRIMARY KEY,
  payroll_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  amount DOUBLE PRECISION NOT NULL DEFAULT 0,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_deduction_payroll_id ON deduction_list (payroll_id);

INSERT INTO deduction_list (id, payroll_id, name, amount, date_created) VALUES
(5, 2, 'Cash Advance', 1500, '2022-02-10 08:01:37'),
(6, 2, 'SSS', 300, '2022-02-10 08:01:37'),
(7, 2, 'HMDF', 100, '2022-02-10 08:01:37'),
(8, 2, 'PhilHealth', 379, '2022-02-10 08:01:37')
ON CONFLICT (id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('deduction_list', 'id'), COALESCE((SELECT MAX(id) FROM deduction_list), 1), true);

CREATE TABLE IF NOT EXISTS earning_list (
  id SERIAL PRIMARY KEY,
  payroll_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  amount DOUBLE PRECISION NOT NULL DEFAULT 0,
  taxable SMALLINT NOT NULL DEFAULT 0,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_earning_payroll_id ON earning_list (payroll_id);

CREATE TABLE IF NOT EXISTS settings_list (
  id SERIAL PRIMARY KEY,
  meta_field VARCHAR(255) NOT NULL,
  meta_value TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS tax_table_list (
  tax_id SERIAL PRIMARY KEY,
  payroll_type INTEGER NOT NULL DEFAULT 1,
  range_from DOUBLE PRECISION NOT NULL DEFAULT 0,
  range_to DOUBLE PRECISION NOT NULL DEFAULT 0,
  fixed_tax DOUBLE PRECISION NOT NULL DEFAULT 0,
  percentage_over DOUBLE PRECISION NOT NULL DEFAULT 0,
  effective_date DATE NOT NULL,
  date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO tax_table_list (tax_id, payroll_type, range_from, range_to, fixed_tax, percentage_over, effective_date, date_created) VALUES
(1, 2, 0, 10417, 0, 0, '2022-01-01', '2022-02-10 07:43:16'),
(2, 1, 0, 20833, 0, 0, '2022-01-01', '2022-02-10 07:43:30'),
(3, 1, 20834, 33332, 0, 20, '2022-01-01', '2022-02-10 07:43:54'),
(4, 2, 10418, 166660, 0, 20, '2022-01-01', '2022-02-10 07:44:10'),
(5, 1, 33333, 66666, 2500, 25, '2022-01-01', '2022-02-10 07:44:31'),
(6, 2, 16667, 33332, 1250, 25, '2022-01-01', '2022-02-10 07:44:50'),
(7, 2, 0, 8000, 500, 5, '2022-01-01', '2022-02-10 07:45:24'),
(8, 1, 0, 18000, 1000, 10, '2022-01-01', '2022-02-10 07:45:44')
ON CONFLICT (tax_id) DO NOTHING;

SELECT setval(pg_get_serial_sequence('tax_table_list', 'tax_id'), COALESCE((SELECT MAX(tax_id) FROM tax_table_list), 1), true);
