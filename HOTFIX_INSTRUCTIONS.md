# Hotfix Instructions - Database Sync

This guide fixes the "Unknown column" errors by ensuring your local database schema is up-to-date with the latest PHP code.

## Step 1: Run Migration SQL
The safest way to fix the database is to run the following script in **phpMyAdmin**:

1.  Open phpMyAdmin.
2.  Select your database (usually `cpms_db`).
3.  Click the **SQL** tab.
4.  Copy and paste the contents of `sql/fix_missing_columns.sql`.
5.  Click **Go**.

Alternatively, simply **refreshing the Resume Builder page** will now automatically attempt to add the missing columns for you.

## Step 2: Verify File Replacements
Ensure the following files have been updated:
-   `php/db_migration.php` — The new auto-migration helper.
-   `php/resume_api.php` — Updated with robust error catching.
-   `resume_builder.php` — Updated with auto-migration trigger and error page.
-   `php/save_template.php` — Updated to handle missing columns safely.
-   `php/photo_upload.php` — Updated to handle missing columns safely.

## Step 3: Test Local Environment
1.  **Student Login**: Log in as a student.
2.  **Resume Builder**: Go to `resume_builder.php`. If there was a database error, it should now be fixed-on-load.
3.  **Template Save**: Select a template and click "Save". You should see a success toast.
4.  **Photo Test**: Upload a profile photo. It should save without database errors.
5.  **PDF Download**: Click "Download PDF". It should work as expected.

## Common Mistakes to Avoid
-   **Old MySQL Versions**: Do not use `IF NOT EXISTS` in `ALTER TABLE` manually if you are using MySQL 5.7. Use the `SHOW COLUMNS` check provided in our PHP migration helper.
-   **Session Expiry**: If you see "Access Denied", try logging out and logging back in to refresh your session.
-   **Permissions**: Ensure the `uploads/profile_photos/` folder is writable in XAMPP.

## Technical Support
If Fatal Errors persist, check the `php_error_log` in XAMPP Control Panel for the exact query failing.
