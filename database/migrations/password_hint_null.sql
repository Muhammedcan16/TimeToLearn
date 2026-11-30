-- password_hint plaintext / eski kasa içeriğini temizler.
-- Kolon şema uyumu için kalır; yeni kayıtlarda NULL (veya vault açıksa enc:v1:…).
UPDATE users SET password_hint = NULL WHERE password_hint IS NOT NULL AND password_hint <> '';
