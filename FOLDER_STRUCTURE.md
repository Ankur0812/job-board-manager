# Job Board Manager - Folder Structure & Organization

Complete guide to the plugin's file organization and architecture.

## Plugin Directory Structure

```
job-board-manager/
├── job-board-manager.php          # Plugin main file
├── uninstall.php                  # Cleanup on uninstallation
├── README.md                       # Plugin documentation (main)
├── API_DOCUMENTATION.md            # REST API reference
├── FOLDER_STRUCTURE.md             # This file
├── DATABASE_SCHEMA.md              # Database schema details
├── DATABASE_DOCUMENTATION.md       # Database class documentation
├── SECURITY_PERFORMANCE.md         # Security & performance guidelines
├── SECURITY.php                    # Security guidelines (placeholder)
├── readme.txt                      # WordPress plugin readme
│
├── includes/                       # Plugin logic
│   ├── Core/                       # Core plugin classes
│   │   ├── Autoloader.php         # PSR-4 autoloader
│   │   ├── Plugin.php             # Main plugin singleton
│   │   ├── Activator.php          # Plugin activation hooks
│   │   ├── Deactivator.php        # Plugin deactivation hooks
│   │   ├── Database.php           # Database operations
│   │   └── Security.php           # Security & caching utilities
│   │
│   ├── PostTypes/                  # Custom post types
│   │   └── Job.php                # Job post type definition
│   │
│   ├── Taxonomies/                 # Custom taxonomies
│   │   └── JobCategory.php        # Job category taxonomy
│   │
│   ├── API/                        # REST API endpoints
│   │   └── Rest.php               # REST API controller
│   │
│   ├── Admin/                      # Admin-specific functionality
│   │   └── [future components]
│   │
│   └── Examples/                   # Usage examples
│       └── JobApplicationsExamples.php
│
├── assets/                         # Static files
│   ├── css/                       # Stylesheets
│   ├── js/                        # JavaScript files
│   └── images/                    # Image assets
│
├── templates/                      # HTML templates
│   └── [future templates]
│
└── languages/                      # Translation files
    └── [translation files]
```

---

## Core Files Explanation

### Main Plugin File: `job-board-manager.php`

```php
<?php
/**
 * Plugin Name: Job Board Manager
 * Description: Job Board Manager
 * Version: 1.0.0
 * Author: Ankur Modi
 * Text Domain: job-board-manager
 */
```

**Purpose:** Plugin entry point. Defines plugin metadata and initializes the plugin.

**Key Responsibilities:**
- Defines plugin constants (version, paths, URLs)
- Registers plugin hooks (activation, deactivation)
- Loads the autoloader
- Initializes the main Plugin class

**Constants Defined:**
```php
JBM_VERSION        # Plugin version (1.0.0)
JBM_PLUGIN_FILE    # Full path to main file
JBM_PLUGIN_PATH    # Plugin directory path
JBM_PLUGIN_URL     # Plugin directory URL
```

---

### Core Classes

#### `includes/Core/Autoloader.php`
**Purpose:** PSR-4 namespace autoloader

**Usage:**
```php
// Automatically loads classes from includes/ directory
// JobBoardManager\Core\Database -> includes/Core/Database.php
// JobBoardManager\API\Rest -> includes/API/Rest.php
```

#### `includes/Core/Plugin.php`
**Purpose:** Main plugin singleton class

**Responsibilities:**
- Initialize all components on plugins_loaded hook
- Register post types and taxonomies
- Initialize REST API
- Single instance pattern

**Methods:**
```php
Plugin::get_instance()    # Get singleton instance
->init()                  # Initialize plugin components
```

#### `includes/Core/Activator.php`
**Purpose:** Plugin activation hook handler

**Responsibilities:**
- Create custom database tables
- Register post types and taxonomies
- Create default job categories
- Flush rewrite rules

**Methods:**
```php
Activator::activate()     # Run on plugin activation
```

#### `includes/Core/Deactivator.php`
**Purpose:** Plugin deactivation hook handler

**Responsibilities:**
- Clean up temporary data
- Flush rewrite rules

#### `includes/Core/Database.php`
**Purpose:** Database operations and queries

**Key Methods:**
```php
Database::create_tables()                      # Create custom tables
Database::insert_application()                 # Add new application
Database::get_applications_count_for_job()    # Get count for job
Database::get_applications_count_per_job()    # Get counts for all jobs
Database::get_applications_for_job()          # Get applications list
Database::delete_application()                # Delete application
```

**Features:**
- Input validation
- Prepared statements (SQL injection prevention)
- Automatic cache invalidation
- WP_Error return values for better error handling

#### `includes/Core/Security.php`
**Purpose:** Centralized security and caching utilities

**Key Methods:**
```php
Security::get_cached()              # Get/set cached data
Security::invalidate_cache()        # Clear specific cache
Security::clear_all_caches()        # Clear all plugin caches
Security::sanitize_*()              # Sanitization helpers
Security::escape_*()                # Output escaping helpers
Security::verify_nonce()            # Nonce verification
Security::check_job_capability()    # Permission checks
```

**Features:**
- Object caching with transient fallback
- Unified sanitization methods
- Unified output escaping
- Nonce management
- User capability checks

---

### Post Types & Taxonomies

#### `includes/PostTypes/Job.php`
**Purpose:** Custom Job post type and admin interface

**Key Methods:**
```php
Job::register_post_type()      # Register job CPT
Job::add_meta_boxes()          # Add meta box to job editor
Job::render_meta_box()         # Meta box HTML
Job::save_meta_boxes()         # Save meta data
Job::set_custom_columns()      # Admin list columns
Job::render_custom_column()    # Column content
Job::set_sortable_columns()    # Sortable columns
```

**Post Type:** `job`
**Supports:** Title, Editor, Revisions
**Taxonomies:** job_category

**Meta Fields:**
- job_title
- company_name
- salary
- location
- job_type (full-time, part-time, remote)
- application_deadline

#### `includes/Taxonomies/JobCategory.php`
**Purpose:** Job category taxonomy

**Taxonomy Slug:** `job_category`

**Default Categories:**
- IT
- Marketing
- HR
- Finance

---

### REST API

#### `includes/API/Rest.php`
**Purpose:** REST API endpoints and controllers

**Endpoints:**
```php
GET  /wp-json/jobboard/v1/jobs    # List jobs
POST /wp-json/jobboard/v1/job     # Create job
```

**Key Methods:**
```php
Rest::jobboard_register_routes()         # Register API routes
Rest::get_jobs()                         # GET /jobs handler
Rest::get_jobs_permissions_check()       # GET permissions
Rest::create_job()                       # POST handler
Rest::create_job_permissions_check()     # POST permissions
Rest::prepare_job_response()             # Format job data
Rest::sanitize_category_terms()          # Sanitize taxonomy
Rest::validate_date()                    # Validate dates
```

**Security:**
- User authentication required for POST
- Nonce verification
- Capability checks
- Input validation and sanitization

---

## Directory Organization

### `/includes/` - Plugin Logic

Contains all PHP classes organized by function:

```
includes/
├── Core/              # Core framework classes
├── PostTypes/         # Custom post type handlers
├── Taxonomies/        # Taxonomy handlers
├── API/               # REST API controllers
├── Admin/             # Admin-specific logic
└── Examples/          # Usage examples
```

### `/assets/` - Static Files

Static resources for frontend and admin:

```
assets/
├── css/               # Stylesheets
├── js/                # JavaScript files
└── images/            # Image assets
```

### `/templates/` - Template Files

Reusable template HTML (for future use):

```
templates/
├── job-list.php       # Job listing template
├── job-single.php     # Single job template
└── application.php    # Application form template
```

### `/languages/` - Internationalization

Translation files for multiple languages:

```
languages/
├── job-board-manager-en_US.po
├── job-board-manager-en_US.mo
├── job-board-manager-es_ES.po
└── job-board-manager-es_ES.mo
```

---

## File Naming Conventions

### PHP Classes
- **Location:** `includes/[Namespace]/ClassName.php`
- **Naming:** PascalCase matching class name
- **Namespace:** `JobBoardManager\[Path]`

**Example:**
```php
// File: includes/Core/Database.php
// Class: JobBoardManager\Core\Database
namespace JobBoardManager\Core;

class Database { }
```

### Actions & Filters
- **Naming:** snake_case with `jbm_` prefix
- **Example:** `jbm_job_created`, `jbm_application_submitted`

### Post Type & Taxonomy
- **Post Type:** `job`
- **Taxonomy:** `job_category`

---

## Class Dependencies

### Core Dependencies
```
Plugin
  ├── PostTypes\Job
  ├── Taxonomies\JobCategory
  ├── API\Rest
  └── Core\Database
      └── Core\Security

Security
  └── Cache & Sanitization
```

### Loading Order
1. **Autoloader** - Registers class loading
2. **Plugin** - Main plugin class
3. **Activation** - Create tables & taxonomy
4. **plugins_loaded** - Initialize components

---

## Database Tables

### WordPress Native Tables (Used)
- `wp_posts` - Job posts
- `wp_postmeta` - Job metadata (salary, location, etc.)
- `wp_term_relationships` - Category associations
- `wp_termmeta` - Category metadata

### Custom Tables (Created by Plugin)
- `wp_job_applications` - Job applications

See [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) for detailed schema.

---

## Constants & Global Variables

### Plugin Constants
```php
JBM_VERSION              # Plugin version
JBM_PLUGIN_FILE          # Full path to main file
JBM_PLUGIN_PATH          # Plugin directory path
JBM_PLUGIN_URL           # Plugin directory URL
```

### Class Constants
```php
Job::POST_TYPE                    # 'job'
Job::META_NONCE_ACTION           # Nonce action
Job::META_NONCE_NAME             # Nonce name

JobCategory::TAXONOMY_SLUG       # 'job_category'

Security::CACHE_PREFIX           # 'jbm_'
Security::CACHE_TTL              # HOUR_IN_SECONDS
```

---

## Hooks & Filters

### Actions
```php
// Plugin lifecycle
'plugins_loaded'                   # Initialize plugin
'wp_loaded'                        # WordPress fully loaded

// Job post type
'init'                             # Register post type
'add_meta_boxes'                   # Add meta boxes
'save_post'                        # Save post data
'wp_dashboard_setup'               # Dashboard widgets
```

### Filters
```php
// Admin columns
'manage_job_posts_columns'         # Set custom columns
'manage_job_posts_custom_column'   # Render column content
'manage_edit-job_sortable_columns' # Make columns sortable
'posts_search'                     # Extend search
'posts_join'                       # Search join clause
'posts_distinct'                   # Search distinct clause
```

---

## How to Extend the Plugin

### Add a New Meta Field

```php
// In Job.php::render_meta_box()
$custom_field = get_post_meta( $post->ID, 'custom_field', true );
?>
<tr>
    <th><label for="jbm_custom_field"><?php esc_html_e( 'Custom Field' ); ?></label></th>
    <td><input type="text" id="jbm_custom_field" name="jbm_custom_field" value="<?php echo esc_attr( $custom_field ); ?>"></td>
</tr>
<?php

// In Job.php::save_meta_boxes()
$custom_field = isset( $_POST['jbm_custom_field'] ) ? sanitize_text_field( wp_unslash( $_POST['jbm_custom_field'] ) ) : '';
update_post_meta( $post_id, 'custom_field', $custom_field );
```

### Add a New API Endpoint

```php
// In Rest.php::jobboard_register_routes()
register_rest_route(
    'jobboard/v1',
    '/custom-endpoint',
    array(
        'methods' => 'GET',
        'callback' => array( __CLASS__, 'custom_endpoint_handler' ),
        'permission_callback' => 'is_user_logged_in',
    )
);

// Handler method
public static function custom_endpoint_handler( $request ) {
    // Your code here
    return rest_ensure_response( $data );
}
```

### Add a New Custom Column

```php
// In Job.php::set_custom_columns()
$custom['new_column'] = __( 'New Column' );

// In Job.php::render_custom_column()
case 'new_column':
    echo esc_html( get_post_meta( $post_id, 'new_column', true ) );
    break;
```

---

## Development Workflow

### Enable Debug Mode
```php
// In wp-config.php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );

// Errors logged to /wp-content/debug.log
```

### Check Plugin Status
```php
// Verify activation
is_plugin_active( 'job-board-manager/job-board-manager.php' );

// Check database tables
global $wpdb;
$table = $wpdb->prefix . 'job_applications';
$result = $wpdb->get_results( "SHOW TABLES LIKE '{$table}'" );
```

### Clear Caches
```php
// Clear plugin caches
\JobBoardManager\Core\Security::clear_all_caches();

// Clear WordPress caches
wp_cache_flush();
```

---

## Performance Optimization Points

1. **Database Queries** - See `/includes/Core/Database.php`
   - Prepared statements
   - Query limits
   - Pagination

2. **Caching** - See `/includes/Core/Security.php`
   - Object cache
   - Transient fallback
   - Auto-invalidation

3. **Admin Interface** - See `/includes/PostTypes/Job.php`
   - Sortable columns
   - Efficient meta queries
   - Dashboard widget

4. **REST API** - See `/includes/API/Rest.php`
   - Pagination support
   - Result filtering
   - Prepared statements

---

## Security Points

See [SECURITY_PERFORMANCE.md](SECURITY_PERFORMANCE.md) for detailed security guidelines.

**Key Security Implementations:**

1. **Sanitization** - All inputs sanitized in Database class
2. **Escaping** - All outputs escaped in PostTypes and API
3. **Validation** - Job IDs, emails, dates validated
4. **Nonces** - CSRF protection on forms and REST API
5. **Capabilities** - User permission checks
6. **Prepared Statements** - SQL injection prevention
7. **Direct Access** - All files include `defined( 'ABSPATH' ) || exit;`

---

## Testing Checklist

- [ ] Plugin activates without errors
- [ ] Database tables created
- [ ] Job post type visible in admin
- [ ] Job categories created
- [ ] Can create jobs via admin
- [ ] Can view job list in admin
- [ ] Custom columns display correctly
- [ ] Can sort by custom columns
- [ ] API GET /jobs works
- [ ] API POST /job works with auth
- [ ] Applications save correctly
- [ ] Cache invalidates on changes
- [ ] No SQL errors in debug log
- [ ] No PHP errors in debug log

---

For more details, see:
- [README.md](README.md) - Main documentation
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) - API reference
- [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) - Database details
- [SECURITY_PERFORMANCE.md](SECURITY_PERFORMANCE.md) - Security guidelines
