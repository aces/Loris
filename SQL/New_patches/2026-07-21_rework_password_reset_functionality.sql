ALTER TABLE `users`
  DROP COLUMN `PasswordChangeRequired`,
  ADD COLUMN `PasswordResetRequestCount` int unsigned NOT NULL default 0,
  ADD COLUMN `PasswordResetWindowStart` datetime default NULL;
