# Job Board Manager - Database Schema

Complete reference for all database tables, fields, and relationships used by the plugin.

## Overview

The Job Board Manager plugin uses a combination of:
- **WordPress Native Tables** - For posts and metadata
- **Custom Tables** - For job applications storage

---

## WordPress Native Tables

### 1. wp_posts Table (Job Posts)

Stores job post data. The plugin creates posts with `post_type = 'job'`.

#### Relevant Columns

| Column | Type | Description |
|--------|------|-------------|
| `ID` | bigint(20) | Unique post ID |
| `post_type` | varchar(20) | Value: `'job'` |
| `post_status` | varchar(20) | Value: `'publish'` for active jobs |
| `post_title` | text | Job title (shown in admin) |
| `post_content` | longtext | Full job description |
| `post_author` | bigint(20) | User ID of creator |
| `post_date` | datetime | Created date |
| `post_modified` | datetime | Last modified date |
| `post_name` | varchar(200) | URL slug |

#### Example Query

```sql
SELECT ID, post_title, post_status, post_date
FROM wp_posts
WHERE post_type = 'job'
AND post_status = 'publish'
ORDER BY post_date DESC;
```

#### WordPress Functions

```php
// Get job post
$job = get_post( $job_id );
echo $job->post_title;
echo $job->post_content;

// Get all jobs
$jobs = get_posts( array(
    'post_type' => 'job',
    'post_status' => 'publish',
    'posts_per_page' => 20,
) );

// Create job
$job_id = wp_insert_post( array(
    'post_type' => 'job',
    'post_status' => 'publish',
    'post_title' => 'Job Title',
    'post_content' => 'Job Description',
) );

// Delete job
wp_delete_post( $job_id );
```

---

### 2. wp_postmeta Table (Job Metadata)

Stores additional job information as key-value pairs.

#### Relevant Columns

| Column | Type | Description |
|--------|------|-------------|
| `meta_id` | bigint(20) | Unique metadata ID |
| `post_id` | bigint(20) | References `wp_posts.ID` |
| `meta_key` | varchar(255) | Metadata field name |
| `meta_value` | longtext | Metadata field value |

#### Job Metadata Fields

The plugin stores these meta fields for each job:

| Meta Key | Type | Description | Example |
|----------|------|-------------|---------|
| `job_title` | string | Job position title | `"Senior Developer"` |
| `company_name` | string | Hiring company | `"Acme Corp"` |
| `salary` | string | Salary or salary range | `"120000"` |
| `location` | string | Job location | `"San Francisco, CA"` |
| `job_type` | string | Employment type | `"full-time"`, `"part-time"`, `"remote"` |
| `application_deadline` | string | Last date to apply | `"2026-12-31"` |

#### Example Queries

```sql
-- Get all jobs with their salary
SELECT 
    p.ID,
    p.post_title,
    m1.meta_value AS salary,
    m2.meta_value AS location
FROM wp_posts p
LEFT JOIN wp_postmeta m1 ON p.ID = m1.post_id AND m1.meta_key = 'salary'
LEFT JOIN wp_postmeta m2 ON p.ID = m2.post_id AND m2.meta_key = 'location'
WHERE p.post_type = 'job'
AND p.post_status = 'publish';

-- Get jobs by company
SELECT *
FROM wp_posts p
LEFT JOIN wp_postmeta m ON p.ID = m.post_id
WHERE p.post_type = 'job'
AND m.meta_key = 'company_name'
AND m.meta_value = 'Acme Corp';

-- Get remote jobs
SELECT *
FROM wp_posts p
LEFT JOIN wp_postmeta m ON p.ID = m.post_id
WHERE p.post_type = 'job'
AND m.meta_key = 'job_type'
AND m.meta_value = 'remote';
```

#### WordPress Functions

```php
// Get single meta value
$salary = get_post_meta( $job_id, 'salary', true );

// Get all meta for a post
$meta = get_post_meta( $job_id );

// Update meta
update_post_meta( $job_id, 'salary', '150000' );

// Delete meta
delete_post_meta( $job_id, 'salary' );

// Query posts by meta
$jobs = get_posts( array(
    'post_type' => 'job',
    'meta_key' => 'job_type',
    'meta_value' => 'remote',
) );
```

---

### 3. wp_term_relationships Table

Links posts to taxonomy terms (job categories).

#### Relevant Columns

| Column | Type | Description |
|--------|------|-------------|
| `object_id` | bigint(20) | Post ID |
| `term_taxonomy_id` | bigint(20) | References `wp_term_taxonomy` |
| `term_order` | int(11) | Display order |

---

### 4. wp_terms Table (Job Categories)

Stores job category terms.

#### Relevant Columns

| Column | Type | Description |
|--------|------|-------------|
| `term_id` | bigint(20) | Unique term ID |
| `name` | varchar(200) | Category name |
| `slug` | varchar(200) | URL-friendly name |

#### Default Categories

Created on plugin activation:

| ID | Name | Slug |
|----|------|------|
| - | IT | it |
| - | Marketing | marketing |
| - | HR | hr |
| - | Finance | finance |

#### Example Queries

```sql
-- Get all job categories
SELECT t.term_id, t.name, t.slug, COUNT(tr.object_id) as job_count
FROM wp_terms t
LEFT JOIN wp_term_taxonomy tt ON t.term_id = tt.term_id
LEFT JOIN wp_term_relationships tr ON tt.term_taxonomy_id = tr.term_taxonomy_id
WHERE tt.taxonomy = 'job_category'
GROUP BY t.term_id;

-- Get jobs in IT category
SELECT p.*
FROM wp_posts p
INNER JOIN wp_term_relationships tr ON p.ID = tr.object_id
INNER JOIN wp_term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
INNER JOIN wp_terms t ON t.term_id = tt.term_id
WHERE p.post_type = 'job'
AND t.slug = 'it';
```

#### WordPress Functions

```php
// Get post categories
$categories = wp_get_post_terms( $job_id, 'job_category' );
foreach ( $categories as $cat ) {
    echo $cat->name;
}

// Set post categories
wp_set_object_terms( $job_id, array( 'it', 'marketing' ), 'job_category' );

// Get all categories
$categories = get_terms( array(
    'taxonomy' => 'job_category',
    'hide_empty' => false,
) );
```

---

## Custom Tables

### wp_job_applications Table

Stores job application submissions.

#### Schema

```sql
CREATE TABLE wp_job_applications (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    job_id bigint(20) unsigned NOT NULL,
    applicant_name varchar(255) NOT NULL,
    applicant_email varchar(255) NOT NULL,
    resume_link longtext NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY job_id (job_id),
    KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### Columns

| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| `id` | bigint(20) unsigned | No | auto_increment | Unique application ID |
| `job_id` | bigint(20) unsigned | No | - | References `wp_posts.ID` |
| `applicant_name` | varchar(255) | No | - | Full name of applicant |
| `applicant_email` | varchar(255) | No | - | Email address |
| `resume_link` | longtext | No | - | URL to resume/CV |
| `created_at` | datetime | No | CURRENT_TIMESTAMP | Application timestamp |

#### Indexes

| Name | Columns | Purpose |
|------|---------|---------|
| PRIMARY | `id` | Unique identifier |
| job_id | `job_id` | Fast lookups by job |
| created_at | `created_at` | Fast sorting by date |

#### Example Queries

```sql
-- Get all applications for a job
SELECT *
FROM wp_job_applications
WHERE job_id = 123
ORDER BY created_at DESC;

-- Get application count per job
SELECT job_id, COUNT(*) as application_count
FROM wp_job_applications
GROUP BY job_id
ORDER BY application_count DESC;

-- Get applications from last 7 days
SELECT *
FROM wp_job_applications
WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY created_at DESC;

-- Get applicant stats
SELECT 
    COUNT(*) as total_applications,
    COUNT(DISTINCT job_id) as jobs_applied_to,
    COUNT(DISTINCT applicant_email) as unique_applicants,
    MIN(created_at) as first_application,
    MAX(created_at) as last_application
FROM wp_job_applications;

-- Find duplicate applications from same email
SELECT applicant_email, COUNT(*) as count
FROM wp_job_applications
GROUP BY applicant_email
HAVING count > 1
ORDER BY count DESC;
```

#### WordPress Functions

```php
use JobBoardManager\Core\Database;

// Insert application
$app_id = Database::insert_application(
    $job_id,
    'John Doe',
    'john@example.com',
    'https://example.com/resume.pdf'
);

// Get applications for a job
$apps = Database::get_applications_for_job( $job_id, 20, 0 );

// Get application count for job
$count = Database::get_applications_count_for_job( $job_id );

// Get application counts for all jobs
$stats = Database::get_applications_count_per_job();

// Delete application
$result = Database::delete_application( $app_id );
```

---

## Database Relationships

### Post-to-Metadata Relationship

```
wp_posts (ID = 123)
  ├── wp_postmeta (post_id = 123, meta_key = 'job_title')
  ├── wp_postmeta (post_id = 123, meta_key = 'company_name')
  ├── wp_postmeta (post_id = 123, meta_key = 'salary')
  └── wp_postmeta (post_id = 123, meta_key = 'location')
```

### Post-to-Category Relationship

```
wp_posts (ID = 123)
  └── wp_term_relationships
      └── wp_term_taxonomy
          └── wp_terms (IT, Marketing, etc.)
```

### Job-to-Applications Relationship

```
wp_posts (ID = 123, post_type = 'job')
  └── wp_job_applications
      ├── (id = 1, job_id = 123)
      ├── (id = 2, job_id = 123)
      └── (id = 3, job_id = 123)
```

---

## Data Access Patterns

### Full Job Object (with all metadata)

```php
$job = get_post( 123 );
$job_data = array(
    'id'       => $job->ID,
    'title'    => $job->post_title,
    'content'  => $job->post_content,
    'created'  => $job->post_date,
    'modified' => $job->post_modified,
    
    // Metadata
    'job_title' => get_post_meta( 123, 'job_title', true ),
    'company'   => get_post_meta( 123, 'company_name', true ),
    'salary'    => get_post_meta( 123, 'salary', true ),
    'location'  => get_post_meta( 123, 'location', true ),
    'job_type'  => get_post_meta( 123, 'job_type', true ),
    'deadline'  => get_post_meta( 123, 'application_deadline', true ),
    
    // Categories
    'categories' => wp_get_post_terms( 123, 'job_category', array( 'fields' => 'names' ) ),
);
```

### Job List with Pagination

```php
$jobs = get_posts( array(
    'post_type'      => 'job',
    'post_status'    => 'publish',
    'posts_per_page' => 20,
    'paged'          => 1,
    'orderby'        => 'post_date',
    'order'          => 'DESC',
) );

foreach ( $jobs as $job ) {
    $data[] = array(
        'title'       => $job->post_title,
        'company'     => get_post_meta( $job->ID, 'company_name', true ),
        'location'    => get_post_meta( $job->ID, 'location', true ),
        'job_type'    => get_post_meta( $job->ID, 'job_type', true ),
    );
}
```

### Application Statistics

```php
// Applications per job
$stats = Database::get_applications_count_per_job();

// Output:
// [
//   {job_id: 123, application_count: 5},
//   {job_id: 124, application_count: 3},
//   {job_id: 125, application_count: 1},
// ]

foreach ( $stats as $stat ) {
    echo 'Job ' . $stat->job_id . ': ' . $stat->application_count . ' applications';
}
```

---

## Performance Considerations

### Indexing Strategy

| Table | Index | Purpose |
|-------|-------|---------|
| wp_postmeta | post_id, meta_key | Fast meta lookups |
| wp_job_applications | job_id | Fast application filtering |
| wp_job_applications | created_at | Fast date-based sorting |

### Query Optimization

**Avoid N+1 queries:**
```php
// ❌ Bad - Queries database for each job's salary
$jobs = get_posts( array( 'post_type' => 'job' ) );
foreach ( $jobs as $job ) {
    $salary = get_post_meta( $job->ID, 'salary', true ); // N queries
}

// ✅ Good - Single query with meta
$jobs = get_posts( array(
    'post_type'  => 'job',
    'meta_query' => array(
        array(
            'key'     => 'salary',
            'compare' => 'EXISTS',
        ),
    ),
) );
```

### Caching Strategy

```php
// Cache expensive queries
$count = Security::get_cached(
    'applications_count_for_job_' . $job_id,
    function() use ( $job_id ) {
        return Database::get_applications_count_for_job( $job_id );
    },
    HOUR_IN_SECONDS
);
```

---

## Database Maintenance

### Backup Data

```sql
-- Backup job posts
SELECT * FROM wp_posts WHERE post_type = 'job' INTO OUTFILE '/tmp/jobs_backup.csv' FIELDS TERMINATED BY ',';

-- Backup applications
SELECT * FROM wp_job_applications INTO OUTFILE '/tmp/apps_backup.csv' FIELDS TERMINATED BY ',';
```

### Optimize Tables

```sql
-- Optimize WordPress tables
OPTIMIZE TABLE wp_posts;
OPTIMIZE TABLE wp_postmeta;

-- Optimize custom table
OPTIMIZE TABLE wp_job_applications;
```

### Check Table Integrity

```sql
-- Check for corruption
CHECK TABLE wp_posts;
CHECK TABLE wp_postmeta;
CHECK TABLE wp_job_applications;

-- Repair if needed
REPAIR TABLE wp_job_applications;
```

---

## Migration Guide

### Backup Before Migration

```bash
# Backup database
mysqldump -u username -p database_name > backup.sql

# Backup plugin files
cp -r wp-content/plugins/job-board-manager backup/
```

### Update Post Type

```php
// If renaming post type from 'job_posting' to 'job'
UPDATE wp_posts SET post_type = 'job' WHERE post_type = 'job_posting';
UPDATE wp_postmeta SET meta_key = 'jbm_salary' WHERE meta_key = 'job_posting_salary';
```

### Migrate Metadata

```php
// Migrate from old meta key to new
UPDATE wp_postmeta
SET meta_key = 'salary'
WHERE meta_key = 'old_salary_key'
AND post_id IN (SELECT ID FROM wp_posts WHERE post_type = 'job');
```

---

## Troubleshooting

### Check Database Tables

```php
global $wpdb;

// Check if custom table exists
$table = $wpdb->prefix . 'job_applications';
$result = $wpdb->get_results( "SHOW TABLES LIKE '{$table}'" );

if ( empty( $result ) ) {
    echo 'Table not found!';
}
```

### Verify Data Integrity

```php
// Check for orphaned metadata (post doesn't exist)
$orphaned = $wpdb->get_results( "
    SELECT m.* 
    FROM {$wpdb->postmeta} m
    WHERE m.post_id NOT IN (SELECT ID FROM {$wpdb->posts})
    AND m.post_id IN (
        SELECT DISTINCT post_id FROM {$wpdb->postmeta}
        WHERE meta_key LIKE 'jbm_%'
    )
" );

// Check for applications pointing to non-existent jobs
$orphaned_apps = $wpdb->get_results( "
    SELECT ja.*
    FROM {$wpdb->prefix}job_applications ja
    WHERE ja.job_id NOT IN (SELECT ID FROM {$wpdb->posts} WHERE post_type = 'job')
" );
```

---

## SQL Examples

### Get Jobs with Application Counts

```sql
SELECT 
    p.ID,
    p.post_title,
    pm.salary,
    COUNT(ja.id) as application_count
FROM wp_posts p
LEFT JOIN wp_postmeta pm ON p.ID = pm.post_id AND pm.meta_key = 'salary'
LEFT JOIN wp_job_applications ja ON p.ID = ja.job_id
WHERE p.post_type = 'job'
AND p.post_status = 'publish'
GROUP BY p.ID
ORDER BY application_count DESC;
```

### Get Jobs Expiring Soon

```sql
SELECT *
FROM wp_posts p
LEFT JOIN wp_postmeta m ON p.ID = m.post_id AND m.meta_key = 'application_deadline'
WHERE p.post_type = 'job'
AND m.meta_value BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY);
```

### Get High-Value Jobs (by application count)

```sql
SELECT 
    p.ID,
    p.post_title,
    COUNT(ja.id) as applications
FROM wp_posts p
LEFT JOIN wp_job_applications ja ON p.ID = ja.job_id
WHERE p.post_type = 'job'
GROUP BY p.ID
HAVING applications > 10
ORDER BY applications DESC;
```

---

For more details, see:
- [README.md](README.md) - Plugin overview
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) - API reference
- [FOLDER_STRUCTURE.md](FOLDER_STRUCTURE.md) - File organization
- [DATABASE_DOCUMENTATION.md](DATABASE_DOCUMENTATION.md) - Database class docs
