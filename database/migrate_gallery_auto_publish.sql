-- New album photos publish immediately. Move previously pending photos out of the queue.
ALTER TABLE user_photos ALTER COLUMN status SET DEFAULT 'approved';
UPDATE user_photos SET status = 'approved' WHERE status = 'pending';
