-- HR-owned core tables (Pass 226).
-- Ownership transfer: the HR App now owns the employee identity,
-- attendance, leave, holiday and schedule masters. Physical table
-- names (sbaio_*) and column shapes are preserved verbatim from the
-- SBAIO module installers so existing IDs and historical records
-- remain stable; SBAIO module installers keep creating the same
-- tables with IF NOT EXISTS, so either owner may run first.
-- Executed by the app migration runner on HR install (disposable-
-- qualified in the sbaio-independence probe). Persistent installs
-- without SBAIO get the shared HR schema from this file alone.

CREATE TABLE IF NOT EXISTS sbaio_staff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        legacy_sn VARCHAR(40) NULL,
        employee_code VARCHAR(60) NULL,
        full_name VARCHAR(190) NOT NULL,
        name_ref VARCHAR(220) NULL,
        email VARCHAR(190) NULL,
        role_label VARCHAR(120) NULL,
        staff_type VARCHAR(80) NULL,
        salary_type VARCHAR(60) NULL,
        salary_rate DECIMAL(12,2) NULL,
        helper_classification VARCHAR(80) NULL,
        nationality VARCHAR(80) NULL,
        gender VARCHAR(40) NULL,
        date_of_birth DATE NULL,
        employment_status VARCHAR(40) NOT NULL DEFAULT 'active',
        department_name VARCHAR(120) NULL,
        branch_name VARCHAR(120) NULL,
        hire_date DATE NULL,
        join_date DATE NULL,
        exit_date DATE NULL,
        legacy_job_details VARCHAR(190) NULL,
        residence_card_front VARCHAR(255) NULL,
        residence_card_back VARCHAR(255) NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbaio_attendance_daily (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NULL,
        attendance_date DATE NOT NULL,
        work_start_at DATETIME NULL,
        work_end_at DATETIME NULL,
        break_start_at DATETIME NULL,
        break_end_at DATETIME NULL,
        day_marker VARCHAR(40) NOT NULL DEFAULT 'workday',
        source_label VARCHAR(80) NOT NULL DEFAULT 'manual',
        is_manual_correction TINYINT(1) NOT NULL DEFAULT 0,
        correction_note TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_sbaio_attendance_staff_date (staff_id, attendance_date),
        KEY idx_sbaio_attendance_date (attendance_date),
        KEY idx_sbaio_attendance_marker (day_marker)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbaio_leave_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NULL,
        legacy_name_ref VARCHAR(220) NULL,
        leave_code VARCHAR(60) NULL,
        leave_type VARCHAR(60) NOT NULL DEFAULT 'leave',
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        partial_day_unit VARCHAR(20) NULL,
        leave_status VARCHAR(40) NOT NULL DEFAULT 'draft',
        notes TEXT NULL,
        approved_by VARCHAR(190) NULL,
        approved_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_sbaio_leave_requests_dates (start_date, end_date),
        KEY idx_sbaio_leave_requests_status (leave_status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbaio_holiday_calendar (
        id INT AUTO_INCREMENT PRIMARY KEY,
        holiday_date DATE NOT NULL,
        holiday_name VARCHAR(190) NOT NULL,
        holiday_type VARCHAR(60) NOT NULL DEFAULT 'public_holiday',
        holiday_code VARCHAR(60) NULL,
        is_closed_day TINYINT(1) NOT NULL DEFAULT 0,
        notes TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_sbaio_holiday_date (holiday_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbaio_schedule_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        template_name VARCHAR(120) NOT NULL,
        shift_code VARCHAR(40) NULL,
        day_of_week VARCHAR(20) NULL,
        range_start_date DATE NULL,
        range_end_date DATE NULL,
        expected_start_time TIME NULL,
        expected_end_time TIME NULL,
        break_start_time TIME NULL,
        break_end_time TIME NULL,
        expected_break_minutes INT NOT NULL DEFAULT 0,
        job_label VARCHAR(120) NULL,
        scheduled_minutes INT NOT NULL DEFAULT 0,
        legacy_name_ref VARCHAR(220) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sbaio_schedule_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NULL,
        organization_id INT NULL,
        machine_id INT NULL,
        assignment_role VARCHAR(40) NULL,
        legacy_name_ref VARCHAR(220) NULL,
        schedule_date DATE NOT NULL,
        template_id INT NULL,
        expected_start_time TIME NULL,
        expected_end_time TIME NULL,
        break_start_time TIME NULL,
        break_end_time TIME NULL,
        expected_break_minutes INT NOT NULL DEFAULT 0,
        day_of_week VARCHAR(20) NULL,
        range_start_date DATE NULL,
        range_end_date DATE NULL,
        job_label VARCHAR(120) NULL,
        scheduled_minutes INT NOT NULL DEFAULT 0,
        assignment_status VARCHAR(40) NOT NULL DEFAULT 'planned',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_sbaio_schedule_assignment_staff_date (staff_id, schedule_date),
        KEY idx_sbaio_schedule_assignments_date (schedule_date),
        KEY idx_sbaio_assignment_org_machine_date (organization_id, machine_id, schedule_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
