# Job Applications Database Documentation

## Overview
The `Database` class provides a complete solution for managing job applications with optimized queries and proper data validation.

## Table Structure

```sql
CREATE TABLE wp_job_applications (
    id bigint(20) unsigned NOT NULL auto_increment,
    job_id bigint(20) unsigned NOT NULL,
    applicant_name varchar(255) NOT NULL,
    applicant_email varchar(255) NOT NULL,
    resume_link longtext NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY job_id (job_id),
    KEY created_at (created_at)
);
```

## Available Methods

### 1. Insert Application
```php
Database::insert_application( $job_id, $name, $email, $resume_link )
```

**Parameters:**
- `$job_id` (int): The ID of the job post
- `$name` (string): Applicant's full name
- `$email` (string): Applicant's email address
- `$resume_link` (string): URL to applicant's resume

**Returns:** Application ID on success, false on failure

**Example:**
```php
$app_id = Database::insert_application(
    123,
    'Jane Smith',
    'jane.smith@example.com',
    'https://example.com/resumes/jane-smith.pdf'
);

if ( $app_id ) {
    echo "Application #{$app_id} created successfully";
}
```

---

### 2. Get Application Count for Specific Job
```php
Database::get_applications_count_for_job( $job_id )
```

**Parameters:**
- `$job_id` (int): The ID of the job post

**Returns:** Integer count of applications

**Example:**
```php
$count = Database::get_applications_count_for_job( 123 );
echo "Job has {$count} applications";
```

**Generated SQL:**
```sql
SELECT COUNT(*) FROM wp_job_applications WHERE job_id = 123
```

---

### 3. Get Application Count Per Job (Optimized)
```php
Database::get_applications_count_per_job()
```

**Returns:** Array of objects with `job_id` and `application_count` properties

**Example:**
```php
$stats = Database::get_applications_count_per_job();

foreach ( $stats as $stat ) {
    printf(
        "Job %d: %d applications\n",
        $stat->job_id,
        $stat->application_count
    );
}
```

**Generated SQL:**
```sql
SELECT job_id, COUNT(*) as application_count 
FROM wp_job_applications
GROUP BY job_id
ORDER BY application_count DESC
```

**Why It's Optimized:**
- Uses `GROUP BY` for efficient aggregation
- Indexes on `job_id` and `created_at` enable fast queries
- Single query instead of loop of individual counts
- Results pre-sorted by count for easy analysis

---

### 4. Get Applications for Specific Job (with Pagination)
```php
Database::get_applications_for_job( $job_id, $limit = 20, $offset = 0 )
```

**Parameters:**
- `$job_id` (int): The ID of the job post
- `$limit` (int): Number of results to return (default: 20)
- `$offset` (int): Number of results to skip (default: 0)

**Returns:** Array of application objects

**Example:**
```php
// Get first 20 applications
$apps = Database::get_applications_for_job( 123, 20, 0 );

foreach ( $apps as $app ) {
    echo $app->applicant_name . " (" . $app->applicant_email . ")\n";
}

// Get next 20 applications (pagination)
$apps_page_2 = Database::get_applications_for_job( 123, 20, 20 );
```

**Generated SQL:**
```sql
SELECT * FROM wp_job_applications 
WHERE job_id = 123
ORDER BY created_at DESC
LIMIT 20 OFFSET 0
```

---

## Advanced Queries

### Get Recent Applications (Last 7 Days)
```php
global $wpdb;

$table = $wpdb->prefix . 'job_applications';
$query = $wpdb->prepare(
    "SELECT * FROM {$table}
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY created_at DESC"
);

$recent_apps = $wpdb->get_results( $query );
```

### Get Applications with Job Details
```php
global $wpdb;

$apps_table = $wpdb->prefix . 'job_applications';
$posts_table = $wpdb->posts;

$query = $wpdb->prepare(
    "SELECT ja.*, p.post_title as job_title
    FROM {$apps_table} ja
    LEFT JOIN {$posts_table} p ON ja.job_id = p.ID
    WHERE ja.job_id = %d
    ORDER BY ja.created_at DESC",
    intval( $job_id )
);

$applications = $wpdb->get_results( $query );
```

### Get Top Performing Jobs by Applications
```php
global $wpdb;

$table = $wpdb->prefix . 'job_applications';

$query = "SELECT job_id, COUNT(*) as application_count
FROM {$table}
GROUP BY job_id
HAVING application_count > 0
ORDER BY application_count DESC
LIMIT 10";

$top_jobs = $wpdb->get_results( $query );
```

### Get Applicant Statistics
```php
global $wpdb;

$table = $wpdb->prefix . 'job_applications';

$query = "SELECT 
    COUNT(*) as total_applications,
    COUNT(DISTINCT job_id) as total_jobs,
    COUNT(DISTINCT applicant_email) as unique_applicants,
    MIN(created_at) as first_application,
    MAX(created_at) as last_application
FROM {$table}";

$stats = $wpdb->get_row( $query );
```

---

## Performance Considerations

1. **Indexes**: Table uses indexes on `job_id` and `created_at` for fast lookups and sorting
2. **GROUP BY**: The optimized query uses GROUP BY for efficient aggregation across jobs
3. **Prepared Statements**: All queries use `$wpdb->prepare()` for SQL injection prevention
4. **Pagination**: Use LIMIT and OFFSET for large datasets
5. **Character Set**: Uses WordPress default charset collation for consistency

---

## Integration Points

### In Admin Pages
Create an admin page showing application statistics:
```php
$stats = Database::get_applications_count_per_job();
// Display in admin dashboard
```

### In REST API
Create an endpoint for job applications:
```php
$apps = Database::get_applications_for_job( $job_id, 50, 0 );
wp_send_json_success( $apps );
```

### In Email Notifications
Send notification on new application:
```php
$app_id = Database::insert_application( $job_id, $name, $email, $resume_link );
if ( $app_id ) {
    // Send email notification to job poster
}
```

---

## Notes

- Created table uses `wp_` prefix (configurable via `$wpdb->prefix`)
- All user inputs are sanitized and escaped
- Dates use MySQL DATETIME format
- `created_at` field automatically sets to current timestamp
