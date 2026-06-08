# Resume Template Builder Installation Guide

This feature uses **mPDF** for generating high-quality PDF resumes. Follow these steps to set it up.

## Option 1: Using Composer (Recommended for Local/Dedicated Server)

If you have Composer installed, run the following command in the project root (`c:\xampp\htdocs\UVPCE`):

```bash
composer require mpdf/mpdf
```

If you don't have a `composer.json` yet, you can create one with:

```json
{
    "require": {
        "mpdf/mpdf": "^8.2"
    }
}
```

## Option 2: Manual Installation (For Shared Hosting)

If you cannot run Composer on your server, follow these steps:

1.  Download the `mpdf` library on your local machine using Composer.
2.  Compress the `vendor` folder created by Composer.
3.  Upload the `vendor.zip` to the root of your project on the server.
4.  Extract the `vendor` folder.
5.  Ensure the `vendor/autoload.php` file exists at `c:\xampp\htdocs\UVPCE\vendor\autoload.php`.

## Directory Permissions

Ensure the following directories are writable by the web server (Apache):

-   `uploads/profile_photos/` (for student photos)
-   `storage/` (for temporary PDF generation files)

## Fallback Feature

If mPDF is not installed or the `vendor/autoload.php` is missing, the system will automatically fall back to **Browser Print**. This will open the resume in a new tab and trigger the browser's print dialog, which allows saving as PDF.

## Database Setup

Make sure to run the SQL script located at `sql/add_template_columns.sql` to update your database schema.
