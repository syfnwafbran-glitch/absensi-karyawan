-- =====================================================================
--  Stored Procedure CRUD tabel `attendance` (7 field data)
--  Field : employee_id, date, check_in, check_out, status, late_minutes, note
--  Impor SETELAH db_absensi_karyawan.sql
-- =====================================================================
USE `db_absensi_karyawan`;

DROP PROCEDURE IF EXISTS sp_attendance_create;
DROP PROCEDURE IF EXISTS sp_attendance_read;
DROP PROCEDURE IF EXISTS sp_attendance_list;
DROP PROCEDURE IF EXISTS sp_attendance_update;
DROP PROCEDURE IF EXISTS sp_attendance_delete;

DELIMITER $$

-- CREATE ---------------------------------------------------------------
CREATE PROCEDURE sp_attendance_create(
    IN p_employee_id  INT UNSIGNED,
    IN p_date         DATE,
    IN p_check_in     TIME,
    IN p_check_out    TIME,
    IN p_status       VARCHAR(10),
    IN p_late_minutes SMALLINT UNSIGNED,
    IN p_note         VARCHAR(255)
)
BEGIN
    IF EXISTS (SELECT 1 FROM attendance WHERE employee_id = p_employee_id AND `date` = p_date) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Absensi karyawan pada tanggal ini sudah ada.';
    END IF;

    INSERT INTO attendance (employee_id, `date`, check_in, check_out, status, late_minutes, note, created_at, updated_at)
    VALUES (p_employee_id, p_date, p_check_in, p_check_out, p_status, p_late_minutes, p_note, NOW(), NOW());

    SELECT LAST_INSERT_ID() AS new_id;
END$$

-- READ (satu data) -----------------------------------------------------
CREATE PROCEDURE sp_attendance_read(IN p_id INT UNSIGNED)
BEGIN
    SELECT a.id, a.employee_id, e.nik, e.name, a.`date`, a.check_in, a.check_out,
           a.status, a.late_minutes, a.note
    FROM attendance a
    JOIN employees e ON e.id = a.employee_id
    WHERE a.id = p_id;
END$$

-- READ (daftar per rentang tanggal) ------------------------------------
CREATE PROCEDURE sp_attendance_list(IN p_from DATE, IN p_to DATE)
BEGIN
    SELECT a.id, e.nik, e.name, d.code AS dept_code, a.`date`, a.check_in, a.check_out,
           a.status, a.late_minutes, a.note
    FROM attendance a
    JOIN employees e   ON e.id = a.employee_id
    JOIN departments d ON d.id = e.department_id
    WHERE a.`date` BETWEEN p_from AND p_to
    ORDER BY a.`date` DESC, e.name ASC;
END$$

-- UPDATE ---------------------------------------------------------------
CREATE PROCEDURE sp_attendance_update(
    IN p_id           INT UNSIGNED,
    IN p_employee_id  INT UNSIGNED,
    IN p_date         DATE,
    IN p_check_in     TIME,
    IN p_check_out    TIME,
    IN p_status       VARCHAR(10),
    IN p_late_minutes SMALLINT UNSIGNED,
    IN p_note         VARCHAR(255)
)
BEGIN
    IF EXISTS (SELECT 1 FROM attendance
               WHERE employee_id = p_employee_id AND `date` = p_date AND id <> p_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Absensi karyawan pada tanggal ini sudah ada.';
    END IF;

    UPDATE attendance
    SET employee_id = p_employee_id, `date` = p_date, check_in = p_check_in,
        check_out = p_check_out, status = p_status, late_minutes = p_late_minutes,
        note = p_note, updated_at = NOW()
    WHERE id = p_id;

    SELECT ROW_COUNT() AS affected;
END$$

-- DELETE ---------------------------------------------------------------
CREATE PROCEDURE sp_attendance_delete(IN p_id INT UNSIGNED)
BEGIN
    DELETE FROM attendance WHERE id = p_id;
    SELECT ROW_COUNT() AS affected;
END$$

DELIMITER ;

-- Contoh pemakaian:
-- CALL sp_attendance_create(1, CURDATE(), '07:55:00', '17:05:00', 'Hadir', 0, NULL);
-- CALL sp_attendance_read(1);
-- CALL sp_attendance_list(CURDATE() - INTERVAL 7 DAY, CURDATE());
-- CALL sp_attendance_update(1, 1, CURDATE(), '08:30:00', '17:00:00', 'Terlambat', 30, 'Macet');
-- CALL sp_attendance_delete(1);
