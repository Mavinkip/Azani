USE azani_isp;

DROP PROCEDURE IF EXISTS RegisterInstitution;
DROP PROCEDURE IF EXISTS RecordRegistrationFee;
DROP PROCEDURE IF EXISTS ProcessMonthlyPayment;

DELIMITER $$

CREATE PROCEDURE RegisterInstitution(
    IN p_name VARCHAR(150),
    IN p_category VARCHAR(20),
    IN p_contact_name VARCHAR(100),
    IN p_contact_position VARCHAR(50),
    IN p_contact_phone VARCHAR(15),
    IN p_contact_email VARCHAR(100),
    IN p_bandwidth VARCHAR(10),
    OUT p_new_id INT
)
BEGIN
    INSERT INTO institutions
        (name, category, contact_name, contact_position, contact_phone, contact_email, current_bandwidth, registration_status, registration_date)
    VALUES
        (p_name, p_category, p_contact_name, p_contact_position, p_contact_phone, p_contact_email, p_bandwidth, 'Pending', CURDATE());

    SET p_new_id = LAST_INSERT_ID();

    INSERT INTO audit_logs (institution_id, action_performed, performed_by)
    VALUES (p_new_id, 'Institution registered', 'System_Automator');
END$$

CREATE PROCEDURE RecordRegistrationFee(
    IN p_institution_id INT
)
BEGIN
    DECLARE v_amount DECIMAL(12,2);

    SELECT CASE current_bandwidth
        WHEN '4MBPS' THEN 15000
        WHEN '10MBPS' THEN 32000
        WHEN '20MBPS' THEN 55000
        WHEN '25MBPS' THEN 68000
        WHEN '50MBPS' THEN 950000
        ELSE 0
    END INTO v_amount
    FROM institutions WHERE id = p_institution_id;

    INSERT INTO bills
        (institution_id, bill_type, amount, discount_applied, fine_applied, billing_date, due_date, payment_status)
    VALUES
        (p_institution_id, 'Registration', v_amount, 0, 0, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Unpaid');

    INSERT INTO audit_logs (institution_id, action_performed, performed_by)
    VALUES (p_institution_id, 'Registration fee billed', 'System_Automator');
END$$

CREATE PROCEDURE ProcessMonthlyPayment(
    IN p_institution_id INT,
    IN p_bill_id INT,
    IN p_amount DECIMAL(12,2),
    IN p_method VARCHAR(20),
    IN p_reference VARCHAR(50)
)
BEGIN
    DECLARE v_net DECIMAL(12,2);

    INSERT INTO payments (institution_id, bill_id, amount_paid, payment_date, payment_method, reference_number)
    VALUES (p_institution_id, p_bill_id, p_amount, CURDATE(), p_method, p_reference);

    SELECT net_amount INTO v_net FROM bills WHERE id = p_bill_id;

    UPDATE bills
    SET payment_status = IF(p_amount >= v_net, 'Paid', 'Partially Paid')
    WHERE id = p_bill_id;

    INSERT INTO audit_logs (institution_id, action_performed, performed_by)
    VALUES (p_institution_id, CONCAT('Payment of ', p_amount, ' posted to bill #', p_bill_id), 'System_Automator');
END$$

DELIMITER ;