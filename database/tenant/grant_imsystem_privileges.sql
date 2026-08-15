-- UNE FOIS (hors application) — à lancer dans HeidiSQL / phpMyAdmin / mysql CLI
-- avec un compte DBA. L'application utilise ENSUITE uniquement « imsystem ».

CREATE USER IF NOT EXISTS 'imsystem'@'localhost' IDENTIFIED BY '231212';
CREATE USER IF NOT EXISTS 'imsystem'@'127.0.0.1' IDENTIFIED BY '231212';
CREATE USER IF NOT EXISTS 'imsystem'@'%' IDENTIFIED BY '231212';

ALTER USER 'imsystem'@'localhost' IDENTIFIED BY '231212';
ALTER USER 'imsystem'@'127.0.0.1' IDENTIFIED BY '231212';
ALTER USER 'imsystem'@'%' IDENTIFIED BY '231212';

GRANT ALL PRIVILEGES ON *.* TO 'imsystem'@'localhost' WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON *.* TO 'imsystem'@'127.0.0.1' WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON *.* TO 'imsystem'@'%' WITH GRANT OPTION;

FLUSH PRIVILEGES;

-- Bases déjà créées sans droits :
GRANT ALL PRIVILEGES ON `ims_kibonge`.* TO 'imsystem'@'localhost';
GRANT ALL PRIVILEGES ON `ims_kibonge`.* TO 'imsystem'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `ims_kibonge`.* TO 'imsystem'@'%';
FLUSH PRIVILEGES;
