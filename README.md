# suto-staff-new

Staff / booking management system (PHP).

## Setup

```bash
composer install
npm install
```

Copy / configure `config.php` with your database credentials, and make sure
the `upload/` sub-folders (`excel_upload`, `slip_upload`, `staff_images`,
`templates`) are writable by the web server.

> Note: `node_modules/`, `vendor/` and uploaded files in `upload/` are
> git-ignored and are not stored in this repository.
