-- password_hint: şifre kasası (AES mühür) için genişlet
ALTER TABLE users MODIFY COLUMN password_hint VARCHAR(255) DEFAULT NULL;
