# Job Board Manager - Security & Performance Guidelines

## Security Implementation

### 1. Direct File Access Prevention
All plugin files include the following check at the top:
```php
defined( 'ABSPATH' ) || exit;
```

This prevents direct file access via the browser (e.g., `https://example.com/wp-content/plugins/job-board-manager/includes/Core/Database.php`).

### 2. Input Sanitization
The `Security` class provides centralized sanitization methods:

```php
// Text input
Security::sanitize_text( $input );

// Email input
Security::sanitize_email( $email );

// URL input
Security::sanitize_url( $url );

// Textarea input
Security::sanitize_textarea( $textarea );

// Integer input
Security::sanitize_int( $value );
```

**Usage Example:**
```php
$name = Security::sanitize_text( $_POST['applicant_name'] );
$email = Security::sanitize_email( $_POST['applicant_email'] );
```

### 3. Output Escaping
All output must be escaped using WordPress functions. The `Security` class provides helpers:

```php
// Escape text for HTML display
echo Security::escape_text( $post->post_title );

// Escape URLs
echo Security::escape_url( get_permalink( $post ) );

// Escape and allow safe HTML
echo Security::escape_html( $post->post_content );
```

### 4. Database Queries
All database queries use prepared statements to prevent SQL injection:

```php
$query = $wpdb->prepare(
    "SELECT * FROM {$table} WHERE job_id = %d AND email = %s",
    intval( $job_id ),
    $email
);
```

**Placeholder Types:**
- `%d` - Integer
- `%s` - String
- `%f` - Float

### 5. WordPress Nonces
Nonces protect against CSRF attacks. They're used in:

- Form submissions
- AJAX requests
- REST API endpoints

**Creating a Nonce:**
```php
wp_nonce_field( 'jbm_save_job_meta', 'jbm_job_meta_nonce' );
```

**Verifying a Nonce:**
```php
if ( ! isset( $_POST['jbm_job_meta_nonce'] ) || 
     ! wp_verify_nonce( $_POST['jbm_job_meta_nonce'], 'jbm_save_job_meta' ) ) {
    wp_die( 'Nonce verification failed' );
}
```

**REST API Nonce:**
```php
$nonce = $request->get_header( 'X-WP-Nonce' );
if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
    return new \WP_Error( 'invalid_nonce', 'Invalid nonce' );
}
```

### 6. User Capability Checks
All sensitive operations check user permissions:

```php
// Check if user can edit posts
if ( ! current_user_can( 'edit_posts' ) ) {
    return new \WP_Error( 'forbidden', 'You do not have permission' );
}

// Check if user can delete a specific post
if ( ! current_user_can( 'delete_post', $post_id ) ) {
    wp_die( 'You do not have permission to delete this post' );
}
```

**Use the Security class:**
```php
if ( ! Security::check_job_capability( 'edit', $post_id ) ) {
    return new \WP_Error( 'forbidden', 'Insufficient permissions' );
}
```

### 7. Input Validation
All user inputs must be validated:

**Job ID Validation:**
```php
if ( ! Security::validate_job_id( $job_id ) ) {
    return new \WP_Error( 'invalid_job_id', 'Invalid job ID' );
}
```

**Email Validation:**
```php
if ( ! is_email( $email ) ) {
    return new \WP_Error( 'invalid_email', 'Invalid email address' );
}
```

**URL Validation:**
```php
if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
    return new \WP_Error( 'invalid_url', 'Invalid URL' );
}
```

### 8. Data Validation
Database methods return `WP_Error` on validation failures:

```php
$app_id = Database::insert_application( $job_id, $name, $email, $resume_link );

if ( is_wp_error( $app_id ) ) {
    // Handle error
    echo $app_id->get_error_message();
} else {
    // Success
    echo 'Application ID: ' . $app_id;
}
```

---

## Performance Implementation

### 1. Caching Strategy
The `Security` class provides caching methods using both WP Object Cache and Transients:

```php
$data = Security::get_cached(
    'my_cache_key',
    function() {
        // This callback is called if cache misses
        return expensive_query();
    },
    HOUR_IN_SECONDS  // TTL
);
```

**Cache Invalidation:**
```php
// Invalidate specific cache
Security::invalidate_cache( 'applications_count_per_job' );

// Clear all plugin caches
Security::clear_all_caches();
```

### 2. Cached Database Operations
Frequently accessed data is cached:

**Application Counts (1-hour cache):**
```php
// Gets all jobs with their application counts
// Results cached automatically
$stats = Database::get_applications_count_per_job();

// Get count for specific job (cached per job)
$count = Database::get_applications_count_for_job( $job_id );
```

### 3. Query Optimization
Avoid N+1 queries using pagination:

**Paginated Results:**
```php
// Limit max 20 results per page (max allowed: 100)
$apps = Database::get_applications_for_job( $job_id, 20, 0 );

// Pagination example
$page = 2;
$per_page = 20;
$offset = ( $page - 1 ) * $per_page;
$apps = Database::get_applications_for_job( $job_id, $per_page, $offset );
```

### 4. REST API Pagination
The GET /jobs endpoint supports pagination to avoid loading all posts:

```
GET /wp-json/jobboard/v1/jobs?page=1&per_page=20
```

**Parameters:**
- `page` (integer, default: 1) - Page number
- `per_page` (integer, default: 20, max: 100) - Results per page

### 5. Database Indexes
Frequently queried columns are indexed:

```sql
KEY job_id (job_id)
KEY created_at (created_at)
```

These indexes speed up lookups and sorting.

### 6. Avoiding Unnecessary Queries

**Use WordPress Functions:**
- `get_posts()` - Query posts with caching
- `wp_get_post_terms()` - Get post terms
- `get_post_meta()` - Get post metadata

**Pre-load Related Data:**
```php
// Instead of individual queries for each job
$jobs = get_posts( array( 'post_type' => 'job', 'posts_per_page' => 20 ) );

// Prepare all responses at once
$data = array();
foreach ( $jobs as $job ) {
    $data[] = Rest::prepare_job_response( $job );
}
```

### 7. Transient Caching for Expensive Operations
Use WordPress transients for temporary caching:

```php
$cache_key = 'jbm_applications_count_per_job';
$cached = get_transient( $cache_key );

if ( false === $cached ) {
    $cached = Database::get_applications_count_per_job_uncached();
    set_transient( $cache_key, $cached, HOUR_IN_SECONDS );
}

return $cached;
```

---

## Security Checklist

- [x] All files prevent direct access with `defined( 'ABSPATH' ) || exit;`
- [x] All inputs are sanitized before processing
- [x] All outputs are escaped before display
- [x] Database queries use prepared statements
- [x] Forms use WordPress nonces
- [x] REST API endpoints verify nonces
- [x] All sensitive operations check user capabilities
- [x] Invalid inputs return WP_Error with descriptive messages
- [x] File uploads (if any) are validated
- [x] SQL injection protection via prepared statements
- [x] XSS protection via escaping and sanitization
- [x] CSRF protection via nonces

## Performance Checklist

- [x] Expensive queries are cached with transients
- [x] REST API endpoints support pagination
- [x] Database tables have proper indexes
- [x] N+1 query problems avoided using pagination
- [x] Object caching layer implemented
- [x] Automatic cache invalidation on data changes
- [x] Query limits prevent loading excessive data
- [x] Database methods return errors instead of false for better debugging

---

## Implementation Examples

### Example 1: Safely Insert Application
```php
$app_id = Database::insert_application(
    $_POST['job_id'],      // Will be validated
    $_POST['name'],        // Will be sanitized
    $_POST['email'],       // Will be validated and sanitized
    $_POST['resume']       // Will be sanitized as URL
);

if ( is_wp_error( $app_id ) ) {
    return $app_id;  // Return error to client
}

// Success
return array( 'application_id' => $app_id );
```

### Example 2: Safely Display Job Data
```php
$job = get_post( $job_id );

echo Security::escape_text( $job->post_title );
echo Security::escape_url( get_permalink( $job ) );
echo Security::escape_text( get_post_meta( $job_id, 'company_name', true ) );
```

### Example 3: Cached Statistics
```php
// This will use cache if available, query DB if not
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

## Common Vulnerabilities & Prevention

### SQL Injection
**❌ Don't:**
```php
$query = $wpdb->get_results( "SELECT * FROM {$table} WHERE job_id = " . $_POST['job_id'] );
```

**✅ Do:**
```php
$query = $wpdb->prepare( "SELECT * FROM {$table} WHERE job_id = %d", intval( $_POST['job_id'] ) );
```

### XSS (Cross-Site Scripting)
**❌ Don't:**
```php
echo $post->post_title;  // Unescaped output
```

**✅ Do:**
```php
echo esc_html( $post->post_title );
```

### CSRF (Cross-Site Request Forgery)
**❌ Don't:**
```php
if ( isset( $_POST['delete_job'] ) ) {
    wp_delete_post( $_POST['job_id'] );
}
```

**✅ Do:**
```php
if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'delete_job' ) ) {
    wp_die( 'Security check failed' );
}

wp_delete_post( intval( $_POST['job_id'] ) );
```

---

## Resources

- [WordPress Plugin Security](https://developer.wordpress.org/plugins/security/)
- [Data Validation](https://developer.wordpress.org/plugins/security/data-validation/)
- [Sanitizing Input](https://developer.wordpress.org/plugins/security/sanitizing-input/)
- [Escaping Output](https://developer.wordpress.org/plugins/security/escaping-output/)
- [Nonces](https://developer.wordpress.org/plugins/security/nonces/)
- [Capabilities](https://developer.wordpress.org/plugins/security/capabilities/)
