-- "Was ist neu" (issue #145, docs/spec/06-oberflaeche.md section 7): the
-- version whose news an account has seen last. The dialog after an update
-- shows the versions after it up to the running one; "Verstanden" or
-- closing it sets the running version.
--
-- Accounts that exist now get 0.8.0, the release before this one, so they
-- see exactly the news of 0.9.0 after the update. New accounts get the
-- running version when they are created (no dialog). NULL - an account
-- created by an older release after a rollback - shows no dialog.
--
-- Only a new column: the previous release ignores it (compatible one
-- version back, 03 section 4).
ALTER TABLE `user` ADD COLUMN neuigkeiten_gesehen VARCHAR(32) NULL;

UPDATE `user` SET neuigkeiten_gesehen = '0.8.0';
