-- Import investee → IM-SYSTEM (licences + modules + devices/PCs)
-- Généré 2026-07-24T14:10:53+00:00
START TRANSACTION;
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('annulations', 'Annulations', 'Annulations de transactions', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('apartments', 'Gestion Appartements', 'Propriétés, locataires, baux', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('marketeur', 'Marketeur', 'Représentants', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('depot_relais', 'Dépôt Relais Boissons', 'Achats usine, consignes', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('exportations', 'Exportations', 'Exportations et lots', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('besoins', 'Expressions des Besoins', 'Demandes et besoins', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('precommandes', 'Précommandes', 'Précommandes clients', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('budget', 'Suivi Budget', 'Prévisions', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('super_agent', 'Super Agent', 'Multi-points', 200, 1);
INSERT IGNORE INTO t_licence_modules_catalog (code, name, description, sort_order, is_active) VALUES ('tontine', 'Tontine', 'Groupes épargne', 200, 1);

-- ========== VIUNDUSIVYOLO (CT8J-8AU4-47MG) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('CT8J-8AU4-47MG', 'vindusivyolo', 'inves2504808_16vy54r', 'VIUNDUSIVYOLO', '2026-05-07', '2027-05-07', 13, 'active', 'Importé depuis investee dump inves2504808 (old_id=9, old_db=inves2504808_16vy54r)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'precommandes';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'CT8J-8AU4-47MG' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B2D5E3E', 'BrowserName.chrome', '2026-05-09 10:39:00' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-19C71F82', 'BrowserName.chrome', '2026-05-09 11:47:43' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-13 13:37:19' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'BP2A.250605.031.A3', 'SM-S9060', '2026-05-14 11:07:52' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'AP3A.240905.015.A2', 'TECNO CM5', '2026-05-23 08:16:27' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{3D8DDB9C-0879-4E4A-9AD8-AC14E675D948}', 'DESKTOP-VOJ8LUU', '2026-05-27 14:44:06' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{B5F1AAA6-4578-415D-AF42-43113FAEEF08}', 'DESKTOP-USBV12H', '2026-05-29 11:17:25' FROM tlicence l WHERE l.licence_key = 'CT8J-8AU4-47MG';

-- ========== MAISON TECHNO (96FN-5QJO-66JE) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('96FN-5QJO-66JE', 'techno', 'inves2504808_4sxbbm', 'MAISON TECHNO', '2026-05-07', '2027-05-07', 19, 'active', 'Importé depuis investee dump inves2504808 (old_id=10, old_db=inves2504808_4sxbbm)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '96FN-5QJO-66JE' AND m.code = 'stocks';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B2D5E3E', 'BrowserName.chrome', '2026-05-07 13:30:48' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'TEST-POWERSHELL', 'Test PowerShell', '2026-05-08 07:33:43' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-08 09:21:36' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1422E541', 'BrowserName.edge', '2026-05-09 12:42:34' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'N2G47H', 'V2_PRO', '2026-05-22 14:45:48' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-22 15:19:40' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'AP3A.240905.015.A2', 'TECNO CM5', '2026-05-25 15:01:04' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{FFC1AB99-F14F-4EB0-9DAA-24FA55B1CE0E}', 'DESKTOP-K0AJ65L', '2026-05-26 09:54:40' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'RP1A.200720.011', 'TECNO CG8h', '2026-05-26 10:40:37' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{B5F1AAA6-4578-415D-AF42-43113FAEEF08}', 'DESKTOP-USBV12H', '2026-06-04 16:46:39' FROM tlicence l WHERE l.licence_key = '96FN-5QJO-66JE';

-- ========== AGAPE IN (VXYW-MGN1-IVO7) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('VXYW-MGN1-IVO7', 'agapein', 'inves2504808_5c1prk', 'AGAPE IN', '2026-05-09', '2027-05-09', 10, 'active', 'Importé depuis investee dump inves2504808 (old_id=11, old_db=inves2504808_5c1prk)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'apartments';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'rapports';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'VXYW-MGN1-IVO7' AND m.code = 'salle_fetes';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B2D5E3E', 'BrowserName.chrome', '2026-05-09 11:13:32' FROM tlicence l WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-09 11:18:53' FROM tlicence l WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-10 10:26:56' FROM tlicence l WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{DBA74781-EED2-49F8-B2A4-ED62D644D54F}', 'DESKTOP-SI97G2I', '2026-05-23 10:14:04' FROM tlicence l WHERE l.licence_key = 'VXYW-MGN1-IVO7';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-06-01 10:36:23' FROM tlicence l WHERE l.licence_key = 'VXYW-MGN1-IVO7';

-- ========== LICENCE KAFUA OTOMBA (X08E-R1CU-RHG5) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('X08E-R1CU-RHG5', 'shopnouvelletechnologie', 'inves2504808_172jecg', 'LICENCE KAFUA OTOMBA', '2026-05-10', '2027-05-10', 5, 'active', 'Importé depuis investee dump inves2504808 (old_id=12, old_db=inves2504808_172jecg)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'X08E-R1CU-RHG5';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'X08E-R1CU-RHG5' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'X08E-R1CU-RHG5';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-10 13:13:41' FROM tlicence l WHERE l.licence_key = 'X08E-R1CU-RHG5';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-10 13:29:50' FROM tlicence l WHERE l.licence_key = 'X08E-R1CU-RHG5';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{94F948F7-0047-481C-9313-FF1470591416}', 'INNOCENT', '2026-05-24 13:06:33' FROM tlicence l WHERE l.licence_key = 'X08E-R1CU-RHG5';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-06-14 09:27:57' FROM tlicence l WHERE l.licence_key = 'X08E-R1CU-RHG5';

-- ========== MUSAYI BUSINESS (7SQG-CEA2-USYZ) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('7SQG-CEA2-USYZ', 'musayibusiness', 'inves2504808_15yvzhl', 'MUSAYI BUSINESS', '2026-05-10', '2027-05-10', 3, 'active', 'Importé depuis investee dump inves2504808 (old_id=13, old_db=inves2504808_15yvzhl)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = '7SQG-CEA2-USYZ';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '7SQG-CEA2-USYZ' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = '7SQG-CEA2-USYZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1422E541', 'BrowserName.edge', '2026-05-10 15:22:13' FROM tlicence l WHERE l.licence_key = '7SQG-CEA2-USYZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-17 12:42:36' FROM tlicence l WHERE l.licence_key = '7SQG-CEA2-USYZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'BP2A.250605.031.A3', 'SM-F936N', '2026-05-17 13:02:26' FROM tlicence l WHERE l.licence_key = '7SQG-CEA2-USYZ';

-- ========== LICENCE DE TEST (1RM8-5AT5-E8JZ) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('1RM8-5AT5-E8JZ', 'investee', 'inves2504808_9ay1xy', 'LICENCE DE TEST', '2026-05-10', '2027-05-10', 299, 'active', 'Importé depuis investee dump inves2504808 (old_id=14, old_db=inves2504808_9ay1xy)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'depot_relais';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'exportations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'besoins';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'apartments';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'scolaire';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'hotel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'vehicules';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'marketeur';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'pos_restaurant';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'precommandes';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'rapports';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'salle_fetes';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'budget';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'super_agent';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '1RM8-5AT5-E8JZ' AND m.code = 'tontine';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-13 20:37:43' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-2A55B07', 'BrowserName.edge', '2026-05-17 13:46:49' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B766D96', 'BrowserName.chrome', '2026-05-18 10:35:42' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-71E19ED', 'BrowserName.chrome', '2026-05-18 10:50:50' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-19 05:42:32' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-05-28 08:03:45' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{B5F1AAA6-4578-415D-AF42-43113FAEEF08}', 'DESKTOP-USBV12H', '2026-06-20 14:40:46' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{8069D5ED-CEF0-4EA0-BED2-43906D795D48}', 'DESKTOP-O0F1CAC', '2026-06-24 14:29:53' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{D77CD70A-879C-427F-91D7-F149E4B80521}', 'PC', '2026-06-30 11:56:14' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1FB8A88F', 'BrowserName.chrome', '2026-07-06 10:24:52' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{EF7E9C77-588F-45AF-A16D-1474232D9590}', 'DESKTOP-226B4Q1', '2026-07-08 05:38:03' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{CA33269E-9752-4984-9B01-938B5E1A2844}', 'DESKTOP-D36576R', '2026-07-08 11:18:47' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{2E054B86-181E-49C5-8CEF-FC5A59710EF7}', 'DESKTOP-HHJ4TRI', '2026-07-14 09:12:18' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{C1C27F18-F8B8-4488-BE99-9CA4552B7072}', 'DESKTOP-PC6G6D0', '2026-07-20 07:48:52' FROM tlicence l WHERE l.licence_key = '1RM8-5AT5-E8JZ';

-- ========== AMIS CLIENTS HOZANNA (YTVU-F7N1-X9XS) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('YTVU-F7N1-X9XS', 'amisclients', 'inves2504808_3mulll', 'AMIS CLIENTS HOZANNA', '2026-05-11', '2027-05-11', 100, 'active', 'Importé depuis investee dump inves2504808 (old_id=15, old_db=inves2504808_3mulll)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'apartments';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'hotel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'marketeur';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'pos_restaurant';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'rapports';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'YTVU-F7N1-X9XS' AND m.code = 'salle_fetes';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-11 08:26:10' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B2D5E3E', 'BrowserName.chrome', '2026-05-11 10:27:56' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-19C71F82', 'BrowserName.chrome', '2026-05-11 11:25:53' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-11 11:49:22' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-11259FF3', 'BrowserName.edge', '2026-05-12 06:46:25' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-88227C9', 'BrowserName.edge', '2026-05-13 08:40:05' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B766D96', 'BrowserName.chrome', '2026-05-16 09:12:53' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-71E19ED', 'BrowserName.chrome', '2026-05-16 09:23:25' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-05-23 10:27:19' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{70AD7BDE-6B6F-4C1A-A85C-A7EC9B24FD3B}', 'DESKTOP-DG75D7P', '2026-05-23 11:35:46' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{440045A2-2CE8-40E5-B5B5-F38711DFC96F}', 'DESKTOP-E5D45GA', '2026-05-23 15:30:08' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{EF7E9C77-588F-45AF-A16D-1474232D9590}', 'DESKTOP-226B4Q1', '2026-05-24 10:48:32' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{7C94F168-3EE5-4703-BF4D-D08023ABA49C}', 'DESKTOP-E4IT2ST', '2026-05-25 08:11:19' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{C41DDB0D-0E06-4CC1-95C3-DF12DD6D8283}', 'DESKTOP-4DS1UV6', '2026-05-25 09:14:46' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{8C6AE000-DE03-4A0C-A8D2-D531F56BFCFE}', 'DESKTOP-2S5UI9M', '2026-05-25 15:49:59' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{96A054B0-001A-4BA9-9F69-13AEDE927633}', 'DESKTOP-MD62RD7', '2026-05-30 13:36:27' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{6DF9248A-D041-454B-971C-AFDB40C57B0D}', 'DESKTOP-53M8D0R', '2026-06-04 05:27:16' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{BE28C984-CCA3-4B1E-967E-76B87D40570C}', 'DESKTOP-CU59ME5', '2026-06-04 10:41:48' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-19782103', 'BrowserName.edge', '2026-06-12 11:50:07' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'UP1A.231005.007', 'SM-G998U1', '2026-06-14 13:19:51' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'TP1A.220624.014', 'PHILIPS S6210', '2026-06-16 17:31:46' FROM tlicence l WHERE l.licence_key = 'YTVU-F7N1-X9XS';

-- ========== ETS LA PROTECTION (2EZX-LO6T-UGFZ) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('2EZX-LO6T-UGFZ', 'protection', 'inves2504808_127mhj0', 'ETS LA PROTECTION', '2026-05-12', '2027-05-12', 29, 'active', 'Importé depuis investee dump inves2504808 (old_id=16, old_db=inves2504808_127mhj0)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'apartments';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'hotel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = '2EZX-LO6T-UGFZ' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-12 15:05:22' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-E314AB1', 'BrowserName.chrome', '2026-05-12 15:50:47' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-19C71F82', 'BrowserName.chrome', '2026-05-12 22:16:18' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-71E19ED', 'BrowserName.chrome', '2026-05-16 16:21:13' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1E2B9864', 'BrowserName.opera', '2026-05-16 21:08:42' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B2D5E3E', 'BrowserName.chrome', '2026-05-18 17:20:02' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-05-23 05:57:46' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{EF57B4AC-088D-48C7-A055-61AA8B966EEE}', 'DESKTOP-JS1P05L', '2026-05-23 11:19:38' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{38B785DB-4E44-4810-8B02-7C3F54DB62D0}', 'DESKTOP-1OUOUC6', '2026-06-12 14:27:41' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-19782103', 'BrowserName.edge', '2026-06-12 15:37:25' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1C8A5E70', 'BrowserName.chrome', '2026-06-16 23:03:53' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-B78343', 'BrowserName.chrome', '2026-06-17 13:38:51' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{761371B0-AE7F-48E4-8ED8-9AAB563D73F4}', 'DESKTOP-MMO9118', '2026-07-01 12:08:06' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1E8CC640', 'BrowserName.chrome', '2026-07-02 17:12:24' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{FF4BB41F-0AB0-4155-AC38-9306C938E666}', 'EtsLAPROTECTIONSERVICE', '2026-07-03 05:29:55' FROM tlicence l WHERE l.licence_key = '2EZX-LO6T-UGFZ';

-- ========== ETS FG (N9UN-OUIZ-9T3E) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('N9UN-OUIZ-9T3E', 'fg', 'inves2504808_6oor7p', 'ETS FG', '2026-05-14', '2027-05-14', 15, 'active', 'Importé depuis investee dump inves2504808 (old_id=17, old_db=inves2504808_6oor7p)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'N9UN-OUIZ-9T3E' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1422E541', 'BrowserName.edge', '2026-05-14 12:48:31' FROM tlicence l WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, 'WEB-1220C68D', 'BrowserName.edge', '2026-05-20 10:55:41' FROM tlicence l WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{34945F73-BC4F-48F6-91E1-EBF8697E7532}', 'DESKTOP-DO58GC6', '2026-06-15 07:55:19' FROM tlicence l WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{AEB3447E-EB74-436A-8A46-751AA18C1A3F}', 'DIEUMERCI', '2026-06-18 12:50:19' FROM tlicence l WHERE l.licence_key = 'N9UN-OUIZ-9T3E';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '56.0.C.0.322', 'SOV42-u', '2026-06-20 08:29:29' FROM tlicence l WHERE l.licence_key = 'N9UN-OUIZ-9T3E';

-- ========== VUKIRA (JISA-PVQK-HJZB) ==========
INSERT INTO tlicence (licence_key, subdomain, database_name, client_name, date_activation, date_expiration, pc_limit, status, notes, provision_status)
VALUES ('JISA-PVQK-HJZB', 'vukira', 'inves2504808_19uo81i', 'VUKIRA', '2026-07-07', '2027-07-07', 50, 'active', 'Importé depuis investee dump inves2504808 (old_id=19, old_db=inves2504808_19uo81i)', 'pending')
ON DUPLICATE KEY UPDATE subdomain=VALUES(subdomain), database_name=VALUES(database_name), client_name=VALUES(client_name),
 date_activation=VALUES(date_activation), date_expiration=VALUES(date_expiration), pc_limit=VALUES(pc_limit), status=VALUES(status), notes=VALUES(notes);
DELETE lm FROM tlicence_modules lm INNER JOIN tlicence l ON l.id = lm.licence_id WHERE l.licence_key = 'JISA-PVQK-HJZB';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'annulations';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'caisse';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'clientele';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'comptabilite';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'facturation';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'stocks';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'personnel';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'precommandes';
INSERT IGNORE INTO tlicence_modules (licence_id, module_id)
SELECT l.id, m.id FROM tlicence l
CROSS JOIN t_licence_modules_catalog m
WHERE l.licence_key = 'JISA-PVQK-HJZB' AND m.code = 'rapports';
DELETE p FROM tlicence_pc p INNER JOIN tlicence l ON l.id = p.licence_id WHERE l.licence_key = 'JISA-PVQK-HJZB';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{B5F1AAA6-4578-415D-AF42-43113FAEEF08}', 'DESKTOP-USBV12H', '2026-07-09 07:59:39' FROM tlicence l WHERE l.licence_key = 'JISA-PVQK-HJZB';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{DBB39D52-6DA6-4D3A-847A-5392A642B7BE}', 'DESKTOP-J6FDP23', '2026-07-14 15:03:37' FROM tlicence l WHERE l.licence_key = 'JISA-PVQK-HJZB';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{95792862-5B59-41C6-9137-E37718BC9446}', 'DESKTOP-1QHM25Q', '2026-07-20 08:40:42' FROM tlicence l WHERE l.licence_key = 'JISA-PVQK-HJZB';
INSERT IGNORE INTO tlicence_pc (licence_id, pc_identifier, pc_name, activated_at)
SELECT l.id, '{CA33269E-9752-4984-9B01-938B5E1A2844}', 'DESKTOP-D36576R', '2026-07-20 15:20:02' FROM tlicence l WHERE l.licence_key = 'JISA-PVQK-HJZB';

-- ========== Clients CRM (titulaires de licence = clients déjà existants) ==========
INSERT INTO t_crm_clients (name, company, pipeline_status, licence_id, notes)
SELECT l.client_name, l.client_name, 'suivi_actif', l.id, 'Client existant — licence déjà en production (import investee)'
FROM tlicence l
WHERE NOT EXISTS (SELECT 1 FROM t_crm_clients c WHERE c.licence_id = l.id);

UPDATE t_crm_clients c
INNER JOIN tlicence l ON l.id = c.licence_id
SET c.pipeline_status = 'suivi_actif',
    c.name = COALESCE(NULLIF(TRIM(c.name), ''), l.client_name),
    c.company = COALESCE(NULLIF(TRIM(c.company), ''), l.client_name)
WHERE l.status = 'active';

COMMIT;
