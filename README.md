# Job Board Manager Plugin

A comprehensive WordPress plugin for managing job postings, applications, and job categories with a robust REST API.

## Table of Contents

- [Installation](#installation)
- [Quick Start](#quick-start)
- [Features](#features)
- [Documentation](#documentation)
- [Support](#support)

---

## Installation

### Requirements

- WordPress 5.9+
- PHP 7.4+
- MySQL 5.7+

### Installation Steps

#### 1. Upload Plugin Files

**Option A: Via FTP/SFTP**
1. Extract `job-board-manager.zip` to your computer
2. Upload the `job-board-manager` folder to `/wp-content/plugins/` on your server
3. Go to WordPress Admin → Plugins
4. Find "Job Board Manager" and click **Activate**

**Option B: Via WordPress Admin**
1. Go to WordPress Admin → Plugins → Add New
2. Click "Upload Plugin"
3. Choose `job-board-manager.zip`
4. Click "Install Now"
5. Click "Activate Plugin"

#### 2. Verify Installation

After activation:
- ✅ Check WordPress Admin → Jobs menu appears
- ✅ Database tables are created automatically
- ✅ Default job categories are created (IT, Marketing, HR, Finance)

#### 3. Initial Setup (Optional)

No additional configuration is required. The plugin works out of the box with sensible defaults.

---

## Quick Start

### Creating Your First Job

1. Go to WordPress Admin → **Jobs** → **Add New**
2. Fill in the job details:
   - **Post Title** - Job Title (required)
   - **Job Details** section:
     - Job Title (meta field)
     - Company Name
     - Salary
     - Location
     - Job Type (Full-time, Part-time, Remote)
     - Application Deadline
   - **Job Category** - Select category (IT, Marketing, HR, Finance)
   - **Content** - Full job description
3. Click **Publish**

### Managing Job Applications

The plugin creates a custom table (`wp_job_applications`) to store applications:
- Applicant Name
- Applicant Email
- Resume Link
- Application Date

#### Viewing Application Statistics

- Admin Dashboard shows "Total Jobs Posted" widget
- Job listing displays custom columns for all metadata
- Sort jobs by Company, Salary, Location, Job Type, or Deadline

---

## Features

### Core Features
- ✅ Custom Job Post Type
- ✅ Job Categories (IT, Marketing, HR, Finance)
- ✅ Job Applications Database
- ✅ Job Metadata (Salary, Location, Job Type, Deadline)
- ✅ Advanced Admin Interface
- ✅ Admin Dashboard Widget

### API Features
- ✅ REST API for Job Management
- ✅ Job Applications API
- ✅ Paginated Results
- ✅ Nonce Security
- ✅ User Capability Checks

### Security Features
- ✅ Input Sanitization
- ✅ Output Escaping
- ✅ SQL Injection Prevention
- ✅ CSRF Protection (Nonces)
- ✅ Direct File Access Prevention
- ✅ User Capability Verification

### Performance Features
- ✅ Object Caching
- ✅ Transient Caching
- ✅ Database Indexes
- ✅ Query Optimization
- ✅ Pagination Support

---

## Documentation

### 📖 Main Documentation Files

| File | Purpose |
|------|---------|
| [README.md](README.md) | Plugin overview and installation *(this file)* |
| [API_DOCUMENTATION.md](API_DOCUMENTATION.md) | Complete REST API reference |
| [FOLDER_STRUCTURE.md](FOLDER_STRUCTURE.md) | Plugin file organization |
| [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) | Database tables and fields |
| [SECURITY_PERFORMANCE.md](SECURITY_PERFORMANCE.md) | Security & performance guidelines |
| [DATABASE_DOCUMENTATION.md](DATABASE_DOCUMENTATION.md) | Database class documentation |

---

## Documentation Index

### For Developers

1. **[API Usage](API_DOCUMENTATION.md)** - How to use the REST API
2. **[Folder Structure](FOLDER_STRUCTURE.md)** - Where everything is located
3. **[Database Schema](DATABASE_SCHEMA.md)** - Database structure details
4. **[Security & Performance](SECURITY_PERFORMANCE.md)** - Best practices

### For Site Administrators

1. **Installation** - See [Installation Steps](#installation) above
2. **Creating Jobs** - See [Quick Start](#quick-start) above
3. **Managing Applications** - See [Managing Job Applications](#managing-job-applications) above

---

## Common Tasks

### Add a New Job Programmatically

```php
$job_id = wp_insert_post( array(
    'post_title' => 'Senior Developer',
    'post_type' => 'job',
    'post_status' => 'publish',
    'post_content' => 'Job description here...',
) );

// Add metadata
update_post_meta( $job_id, 'job_title', 'Senior Developer' );
update_post_meta( $job_id, 'company_name', 'Acme Corp' );
update_post_meta( $job_id, 'salary', '100000' );
update_post_meta( $job_id, 'location', 'San Francisco, CA' );
update_post_meta( $job_id, 'job_type', 'full-time' );
update_post_meta( $job_id, 'application_deadline', '2026-12-31' );
```

### Record an Application

```php
use JobBoardManager\Core\Database;

$app_id = Database::insert_application(
    $job_id,                    // Job ID
    'John Doe',                 // Applicant name
    'john@example.com',         // Applicant email
    'https://example.com/resume.pdf'  // Resume URL
);

if ( ! is_wp_error( $app_id ) ) {
    echo 'Application recorded: ' . $app_id;
}
```

### Get Application Count for a Job

```php
use JobBoardManager\Core\Database;

$count = Database::get_applications_count_for_job( $job_id );
echo 'Total applications: ' . $count;
```

### Get All Job Application Statistics

```php
use JobBoardManager\Core\Database;

$stats = Database::get_applications_count_per_job();
foreach ( $stats as $stat ) {
    printf(
        'Job %d: %d applications',
        $stat->job_id,
        $stat->application_count
    );
}
```

---

## API Overview

The plugin provides a REST API for job management at:

```
/wp-json/jobboard/v1/
```

### Available Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/jobs` | List all published jobs |
| POST | `/job` | Create a new job *(requires auth)* |

See [API_DOCUMENTATION.md](API_DOCUMENTATION.md) for complete details.

### Example API Request

```bash
curl https://example.com/wp-json/jobboard/v1/jobs?page=1&per_page=20
```

---

## Troubleshooting

### Issue: "Jobs" menu doesn't appear in WordPress Admin

**Solution:**
1. Deactivate the plugin
2. Reactivate the plugin
3. Clear WordPress cache (if using cache plugin)
4. Refresh browser

### Issue: Database table not created

**Solution:**
1. Deactivate plugin
2. Reactivate plugin
3. Check WordPress error log for database errors
4. Ensure MySQL user has CREATE TABLE permission

### Issue: Applications not saving

**Solution:**
1. Check that job ID exists: `get_post( $job_id )`
2. Verify email is valid: `is_email( $email )`
3. Ensure resume URL is accessible: `filter_var( $url, FILTER_VALIDATE_URL )`
4. Check database table exists: `wp_job_applications`

---

## Performance Optimization

The plugin includes built-in performance optimizations:

- **Object Caching** - Application counts cached for 1 hour
- **Query Pagination** - API supports up to 100 results per page
- **Database Indexes** - Optimized queries on job_id and created_at
- **Transient Caching** - Fallback caching if object cache unavailable

To clear caches programmatically:

```php
use JobBoardManager\Core\Security;

// Clear specific cache
Security::invalidate_cache( 'applications_count_per_job' );

// Clear all plugin caches
Security::clear_all_caches();
```

---

## Security

The plugin includes comprehensive security measures:

- ✅ **SQL Injection Prevention** - Prepared statements on all queries
- ✅ **XSS Protection** - Input sanitization + output escaping
- ✅ **CSRF Protection** - WordPress nonces on all forms and API
- ✅ **User Verification** - Capability checks on sensitive operations
- ✅ **Data Validation** - All inputs validated before processing

See [SECURITY_PERFORMANCE.md](SECURITY_PERFORMANCE.md) for complete security guidelines.

---

## Uninstallation

### Remove the Plugin

1. Go to WordPress Admin → Plugins
2. Find "Job Board Manager"
3. Click **Deactivate**
4. Click **Delete**
5. Choose **Delete files**

### Clean Up Database (Optional)

The plugin automatically cleans up on deletion:
- ✅ All job posts are moved to trash
- ✅ Application data is preserved in database for 30 days
- ✅ To permanently delete: Use `uninstall.php`

---

## Support & Resources

### Need Help?

1. Check [Troubleshooting](#troubleshooting) section
2. Review [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
3. Check plugin log files in `/wp-content/debug.log`
4. Review security guidelines in [SECURITY_PERFORMANCE.md](SECURITY_PERFORMANCE.md)

### API Documentation

- Complete API reference: [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
- Database schema: [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md)
- Plugin structure: [FOLDER_STRUCTURE.md](FOLDER_STRUCTURE.md)

---

## Version Information

- **Plugin Version:** 1.0.0
- **Minimum WordPress:** 5.9
- **Minimum PHP:** 7.4
- **Last Updated:** June 2, 2026

---

## License

Job Board Manager - © 2026 Ankur Modi

---

## Changelog

### Version 1.0.0 (June 2, 2026)

**Initial Release**
- ✅ Custom Job post type
- ✅ Job Categories
- ✅ Job Applications database
- ✅ REST API for job management
- ✅ Security hardening
- ✅ Performance optimization
- ✅ Comprehensive documentation

---

## Credits

**Author:** Ankur Modi
**Text Domain:** job-board-manager
**Domain Path:** /languages

---

## Frequently Asked Questions

**Q: Can I customize the job categories?**
A: Yes. The default categories are created on activation, but you can add more in WordPress Admin → Jobs → Categories.

**Q: Can I export job applications?**
A: Yes, using the Database class: `Database::get_applications_for_job( $job_id )`

**Q: Does the plugin support job application emails?**
A: The plugin stores applications; you can hook into `jobboard_application_submitted` to send emails using WordPress's `wp_mail()`.

**Q: Can I use this with a custom frontend form?**
A: Yes, use the REST API endpoint `/wp-json/jobboard/v1/job` to submit applications programmatically.

**Q: Is the plugin multisite compatible?**
A: The plugin works with multisite. Each site has its own jobs and applications.

---

For detailed technical documentation, see the individual documentation files listed in the [Documentation](#documentation) section.
