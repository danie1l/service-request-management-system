-- Optional, repeat-safe ServiceDesk showcase data.
-- New demo accounts use password: AdminDemo@2026!
-- Never use these public demo credentials for real accounts.
SET @pw = '$2y$12$Dv3IrYJBMx2NYI3ZDuTTO.TOX6wc8t9u1D8csYP/t1ubU3dZ5nGcm';

INSERT IGNORE INTO users (name,email,password,role) VALUES
('Olivia Bennett','olivia@servicedesk.demo',@pw,'customer'),
('Michael Carter','michael@servicedesk.demo',@pw,'customer'),
('Ava Thompson','ava@servicedesk.demo',@pw,'customer'),
('Jordan Lee','jordan.staff@servicedesk.demo',@pw,'staff');

SET @c1=(SELECT id FROM users WHERE email='customer@servicedesk.demo' LIMIT 1);
SET @c2=(SELECT id FROM users WHERE email='olivia@servicedesk.demo' LIMIT 1);
SET @c3=(SELECT id FROM users WHERE email='michael@servicedesk.demo' LIMIT 1);
SET @c4=(SELECT id FROM users WHERE email='ava@servicedesk.demo' LIMIT 1);
SET @s1=(SELECT id FROM users WHERE email='staff@servicedesk.demo' LIMIT 1);
SET @s2=(SELECT id FROM users WHERE email='jordan.staff@servicedesk.demo' LIMIT 1);
SET @a=(SELECT id FROM users WHERE email='admin@servicedesk.demo' LIMIT 1);

-- Replace the first existing request from the original demo customer, if one exists.
SET @r1=(SELECT id FROM requests WHERE customer_id=@c1 ORDER BY id LIMIT 1);
UPDATE requests SET title='Unable to access company email',category='Account & Access',
description='I can no longer sign in to my company email account. The sign-in page says my password is incorrect, although I was able to access the account yesterday. I need access restored so I can respond to customer messages.',
priority='High',status='In Progress',assigned_to=@s1,updated_at=NOW()-INTERVAL 2 HOUR
WHERE id=@r1;

-- Rewrite existing activity entries for this request so placeholder text is not shown.
UPDATE request_updates SET message=CASE
WHEN update_type='status' THEN 'The support team reviewed the request and recorded the latest progress.'
WHEN update_type='assignment' THEN 'Request assigned to the support team for account access investigation.'
ELSE 'The support team is checking the account configuration and will share another update shortly.'
END WHERE request_id=@r1;

INSERT INTO requests (reference_code,customer_id,assigned_to,title,category,description,priority,status,created_at,updated_at)
SELECT 'SR-DEMO-1001',@c1,@s1,'Unable to access company email','Account & Access','I can no longer sign in to my company email account. The sign-in page says my password is incorrect, although I was able to access the account yesterday. I need access restored so I can respond to customer messages.','High','In Progress',NOW()-INTERVAL 2 DAY,NOW()-INTERVAL 2 HOUR
WHERE @c1 IS NOT NULL AND @r1 IS NULL AND NOT EXISTS(SELECT 1 FROM requests WHERE reference_code='SR-DEMO-1001');

INSERT INTO requests (reference_code,customer_id,assigned_to,title,category,description,priority,status,created_at,updated_at)
SELECT 'SR-DEMO-1002',@c2,@s2,'Laptop running slowly after update','Technical Support','My laptop has become noticeably slower since the latest system update. Startup takes several minutes and applications sometimes stop responding. Please check whether the update or available storage is causing the problem.','Normal','Under Review',NOW()-INTERVAL 3 DAY,NOW()-INTERVAL 1 DAY
WHERE @c2 IS NOT NULL AND NOT EXISTS(SELECT 1 FROM requests WHERE reference_code='SR-DEMO-1002');

INSERT INTO requests (reference_code,customer_id,assigned_to,title,category,description,priority,status,created_at,updated_at)
SELECT 'SR-DEMO-1003',@c3,@s1,'Website account password reset','Account & Access','I have forgotten the password for my customer portal account and the password reset email has not arrived. Please check the reset process and help me regain access.','Low','Awaiting Customer',NOW()-INTERVAL 4 DAY,NOW()-INTERVAL 18 HOUR
WHERE @c3 IS NOT NULL AND NOT EXISTS(SELECT 1 FROM requests WHERE reference_code='SR-DEMO-1003');

INSERT INTO requests (reference_code,customer_id,assigned_to,title,category,description,priority,status,created_at,updated_at)
SELECT 'SR-DEMO-1004',@c4,@s2,'Office printer not connecting to network','Maintenance','The printer on the second floor is showing as offline on staff computers. It is powered on, but print jobs remain in the queue. Please inspect the network connection and restore printing.','High','Submitted',NOW()-INTERVAL 5 HOUR,NOW()-INTERVAL 5 HOUR
WHERE @c4 IS NOT NULL AND NOT EXISTS(SELECT 1 FROM requests WHERE reference_code='SR-DEMO-1004');

INSERT INTO requests (reference_code,customer_id,assigned_to,title,category,description,priority,status,created_at,updated_at)
SELECT 'SR-DEMO-1005',@c2,@s1,'Request for access to shared project folder','Account & Access','I recently joined the operations project and need access to the shared project folder. My team lead has confirmed that access is required for my role. Please review and enable the appropriate permissions.','Normal','Resolved',NOW()-INTERVAL 6 DAY,NOW()-INTERVAL 2 DAY
WHERE @c2 IS NOT NULL AND NOT EXISTS(SELECT 1 FROM requests WHERE reference_code='SR-DEMO-1005');

-- Add activity history only when the corresponding request has no history yet.
INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@c2,'status','Request submitted. The customer reported performance issues following a system update.',NOW()-INTERVAL 3 DAY FROM requests r
WHERE r.reference_code='SR-DEMO-1002' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id);
INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@s2,'status','Status changed to Under Review. Initial checks are being carried out on startup time and available storage.',NOW()-INTERVAL 1 DAY FROM requests r
WHERE r.reference_code='SR-DEMO-1002' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id AND x.update_type='status');

INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@c3,'status','Request submitted. The customer has not received the password reset email.',NOW()-INTERVAL 4 DAY FROM requests r
WHERE r.reference_code='SR-DEMO-1003' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id);
INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@s1,'comment','A password reset email has been sent. Please check your inbox and spam folder, then use the link to set a new password.',NOW()-INTERVAL 18 HOUR FROM requests r
WHERE r.reference_code='SR-DEMO-1003' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id AND x.update_type='comment');

INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@c4,'status','Request submitted. The office printer is currently unavailable to network users.',NOW()-INTERVAL 5 HOUR FROM requests r
WHERE r.reference_code='SR-DEMO-1004' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id);

INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@c2,'status','Request submitted. Access to the shared project folder is required for the operations project.',NOW()-INTERVAL 6 DAY FROM requests r
WHERE r.reference_code='SR-DEMO-1005' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id);
INSERT INTO request_updates(request_id,user_id,update_type,message,created_at)
SELECT r.id,@s1,'status','Status changed to Resolved. The requested folder permissions have been applied and access was confirmed.',NOW()-INTERVAL 2 DAY FROM requests r
WHERE r.reference_code='SR-DEMO-1005' AND NOT EXISTS(SELECT 1 FROM request_updates x WHERE x.request_id=r.id AND x.update_type='status');
