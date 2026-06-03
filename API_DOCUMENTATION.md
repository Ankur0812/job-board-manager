# Job Board Manager - REST API Documentation

Complete reference for the Job Board Manager REST API.

## Base URL

```
/wp-json/jobboard/v1/
```

## Authentication

### Public Endpoints
- **GET** `/jobs` - No authentication required

### Protected Endpoints
- **POST** `/job` - Requires:
  - User logged in
  - `edit_posts` capability
  - Valid WordPress nonce (`X-WP-Nonce` header)

## Response Format

All responses are JSON with the following structure:

### Success Response
```json
{
  "id": 123,
  "title": "Senior Developer",
  "content": "Job description...",
  "company_name": "Acme Corp",
  "salary": "100000",
  "location": "San Francisco, CA",
  "job_type": "full-time",
  "application_deadline": "2026-12-31",
  "categories": ["IT"],
  "link": "https://example.com/job/senior-developer"
}
```

### Error Response
```json
{
  "code": "error_code",
  "message": "Error description",
  "data": {
    "status": 400
  }
}
```

---

## Endpoints

### 1. GET /jobs - List Jobs

Retrieve all published jobs with pagination.

#### URL
```
GET /wp-json/jobboard/v1/jobs
```

#### Query Parameters

| Parameter | Type | Default | Max | Required | Description |
|-----------|------|---------|-----|----------|-------------|
| `page` | integer | 1 | - | No | Page number for pagination |
| `per_page` | integer | 20 | 100 | No | Results per page |

#### Request Examples

**Get first 20 jobs:**
```bash
curl https://example.com/wp-json/jobboard/v1/jobs
```

**Get second page with 50 results:**
```bash
curl https://example.com/wp-json/jobboard/v1/jobs?page=2&per_page=50
```

**Using JavaScript/Fetch:**
```javascript
const response = await fetch(
  'https://example.com/wp-json/jobboard/v1/jobs?page=1&per_page=20'
);
const jobs = await response.json();
console.log(jobs);
```

**Using PHP:**
```php
$args = array(
    'sslverify' => false,
);

$response = wp_remote_get(
    'https://example.com/wp-json/jobboard/v1/jobs?page=1&per_page=20',
    $args
);

$jobs = json_decode( wp_remote_retrieve_body( $response ) );
```

#### Response

```json
[
  {
    "id": 123,
    "title": "Senior Developer",
    "content": "<p>We are looking for a senior developer...</p>",
    "company_name": "Acme Corp",
    "salary": "120000",
    "location": "San Francisco, CA",
    "job_type": "full-time",
    "application_deadline": "2026-12-31",
    "job_title": "Senior Developer",
    "categories": ["IT"],
    "link": "https://example.com/job/senior-developer"
  },
  {
    "id": 124,
    "title": "Marketing Manager",
    "content": "<p>Join our marketing team...</p>",
    "company_name": "Tech Startup Inc",
    "salary": "80000",
    "location": "New York, NY",
    "job_type": "full-time",
    "application_deadline": "2026-11-30",
    "job_title": "Marketing Manager",
    "categories": ["Marketing"],
    "link": "https://example.com/job/marketing-manager"
  }
]
```

#### Status Codes

- **200 OK** - Successfully retrieved jobs
- **400 Bad Request** - Invalid pagination parameters
- **500 Internal Server Error** - Server error

#### Filtering & Searching

Current API doesn't support search. Use WordPress query parameters or fetch and filter client-side:

```javascript
const allJobs = await fetch('/wp-json/jobboard/v1/jobs').then(r => r.json());
const itJobs = allJobs.filter(job => 
  job.categories.includes('IT')
);
```

---

### 2. POST /job - Create Job

Create a new job posting.

#### URL
```
POST /wp-json/jobboard/v1/job
```

#### Authentication Headers

```
X-WP-Nonce: <nonce-value>
```

#### Request Body (JSON)

```json
{
  "title": "Senior Developer",
  "job_title": "Senior Developer",
  "company_name": "Acme Corp",
  "salary": "120000",
  "location": "San Francisco, CA",
  "job_type": "full-time",
  "application_deadline": "2026-12-31",
  "job_category": ["IT"],
  "content": "Full job description HTML..."
}
```

#### Request Parameters

| Parameter | Type | Required | Description | Validation |
|-----------|------|----------|-------------|-----------|
| `title` | string | Yes | Job title | Max 255 chars |
| `job_title` | string | No | Job title meta field | Max 255 chars |
| `company_name` | string | No | Company name | Max 255 chars |
| `salary` | string | No | Salary | Numeric value |
| `location` | string | No | Job location | Max 255 chars |
| `job_type` | string | No | Employment type | `full-time`, `part-time`, or `remote` |
| `application_deadline` | string | No | Application deadline | YYYY-MM-DD format |
| `job_category` | array | No | Job categories | Array of category IDs or names |
| `content` | string | No | Job description | HTML allowed |

#### Request Examples

**Using cURL:**
```bash
curl -X POST https://example.com/wp-json/jobboard/v1/job \
  -H "Content-Type: application/json" \
  -H "X-WP-Nonce: YOUR_NONCE_HERE" \
  -d '{
    "title": "Senior Developer",
    "job_title": "Senior Developer",
    "company_name": "Acme Corp",
    "salary": "120000",
    "location": "San Francisco, CA",
    "job_type": "full-time",
    "application_deadline": "2026-12-31",
    "job_category": ["IT"],
    "content": "Full job description..."
  }'
```

**Using JavaScript/Fetch:**
```javascript
const nonce = document.querySelector('meta[name="wp-nonce"]').content;

const response = await fetch('/wp-json/jobboard/v1/job', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-WP-Nonce': nonce,
  },
  body: JSON.stringify({
    title: 'Senior Developer',
    job_title: 'Senior Developer',
    company_name: 'Acme Corp',
    salary: '120000',
    location: 'San Francisco, CA',
    job_type: 'full-time',
    application_deadline: '2026-12-31',
    job_category: ['IT'],
    content: 'Full job description...',
  }),
});

const newJob = await response.json();
console.log('Job created:', newJob);
```

**Using PHP:**
```php
$nonce = wp_create_nonce( 'wp_rest' );

$args = array(
    'method'      => 'POST',
    'headers'     => array(
        'Content-Type' => 'application/json',
        'X-WP-Nonce'   => $nonce,
    ),
    'body'        => json_encode( array(
        'title'                  => 'Senior Developer',
        'job_title'              => 'Senior Developer',
        'company_name'           => 'Acme Corp',
        'salary'                 => '120000',
        'location'               => 'San Francisco, CA',
        'job_type'               => 'full-time',
        'application_deadline'   => '2026-12-31',
        'job_category'           => array( 'IT' ),
        'content'                => 'Full job description...',
    ) ),
    'sslverify'   => false,
);

$response = wp_remote_post(
    'https://example.com/wp-json/jobboard/v1/job',
    $args
);

$job = json_decode( wp_remote_retrieve_body( $response ) );
```

#### Response

**Success (201 Created):**
```json
{
  "id": 125,
  "title": "Senior Developer",
  "content": "<p>Full job description...</p>",
  "company_name": "Acme Corp",
  "salary": "120000",
  "location": "San Francisco, CA",
  "job_type": "full-time",
  "application_deadline": "2026-12-31",
  "job_title": "Senior Developer",
  "categories": ["IT"],
  "link": "https://example.com/job/senior-developer"
}
```

**Error Response:**
```json
{
  "code": "rest_forbidden",
  "message": "You do not have permission to create jobs.",
  "data": {
    "status": 403
  }
}
```

#### Status Codes

- **201 Created** - Job successfully created
- **400 Bad Request** - Invalid input data
- **401 Unauthorized** - User not logged in
- **403 Forbidden** - User lacks required permission or invalid nonce
- **500 Internal Server Error** - Server error

#### Validation Rules

- **title** - Required, cannot be empty
- **job_type** - Must be one of: `full-time`, `part-time`, `remote`
- **application_deadline** - Must be valid date in YYYY-MM-DD format
- **salary** - Must be numeric if provided
- All fields are sanitized before processing

---

## Job Object Structure

### Full Job Object

```json
{
  "id": 123,
  "title": "Senior Developer",
  "content": "<p>Full job description...</p>",
  "company_name": "Acme Corp",
  "salary": "120000",
  "location": "San Francisco, CA",
  "job_type": "full-time",
  "application_deadline": "2026-12-31",
  "job_title": "Senior Developer",
  "categories": ["IT", "Technology"],
  "link": "https://example.com/job/senior-developer"
}
```

### Field Descriptions

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Unique job post ID |
| `title` | string | Job post title |
| `content` | string | Full job description (HTML) |
| `company_name` | string | Hiring company name |
| `salary` | string | Salary/compensation |
| `location` | string | Job location |
| `job_type` | string | Employment type (full-time, part-time, remote) |
| `application_deadline` | string | Last date to apply (YYYY-MM-DD) |
| `job_title` | string | Job title meta field |
| `categories` | array | Job categories |
| `link` | string | Link to job post |

---

## Error Handling

### Common Errors

#### 400 Bad Request
**Cause:** Invalid input parameters
```json
{
  "code": "rest_missing_title",
  "message": "Job title is required.",
  "data": {
    "status": 400
  }
}
```

#### 401 Unauthorized
**Cause:** User not logged in
```json
{
  "code": "rest_not_logged_in",
  "message": "You must be logged in to create a job.",
  "data": {
    "status": 401
  }
}
```

#### 403 Forbidden
**Cause:** Invalid nonce or insufficient permission
```json
{
  "code": "rest_invalid_nonce",
  "message": "Invalid nonce.",
  "data": {
    "status": 403
  }
}
```

#### 500 Internal Server Error
**Cause:** Server error during processing
```json
{
  "code": "internal_server_error",
  "message": "An internal error occurred.",
  "data": {
    "status": 500
  }
}
```

---

## Rate Limiting

Currently, no rate limiting is implemented. WordPress REST API default rate limits apply based on user roles.

---

## CORS

Cross-Origin Resource Sharing (CORS) is handled by WordPress REST API. By default:
- GET requests are allowed from any origin
- POST requests require proper authentication headers

---

## Examples

### Example 1: Display Jobs on Frontend

```php
<?php
$jobs = wp_remote_get( 'https://example.com/wp-json/jobboard/v1/jobs' );
$jobs = json_decode( wp_remote_retrieve_body( $jobs ) );

foreach ( $jobs as $job ) {
    echo '<h3>' . esc_html( $job->title ) . '</h3>';
    echo '<p>Company: ' . esc_html( $job->company_name ) . '</p>';
    echo '<p>Location: ' . esc_html( $job->location ) . '</p>';
    echo '<a href="' . esc_url( $job->link ) . '">View Job</a>';
}
?>
```

### Example 2: Submit Job via Frontend Form

```javascript
document.getElementById('job-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = {
        title: document.getElementById('title').value,
        company_name: document.getElementById('company').value,
        location: document.getElementById('location').value,
        job_type: document.getElementById('type').value,
        content: document.getElementById('description').value,
    };

    try {
        const response = await fetch('/wp-json/jobboard/v1/job', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': wpNonce,
            },
            body: JSON.stringify(formData),
        });

        if (response.ok) {
            const job = await response.json();
            alert('Job created! ID: ' + job.id);
        } else {
            const error = await response.json();
            alert('Error: ' + error.message);
        }
    } catch (error) {
        console.error('Error:', error);
    }
});
```

### Example 3: Get Applications for a Job

```php
<?php
use JobBoardManager\Core\Database;

// Get all applications for job ID 123
$apps = Database::get_applications_for_job( 123, 50, 0 );

foreach ( $apps as $app ) {
    echo 'Name: ' . esc_html( $app->applicant_name ) . '<br>';
    echo 'Email: ' . esc_html( $app->applicant_email ) . '<br>';
    echo 'Resume: <a href="' . esc_url( $app->resume_link ) . '">Download</a><br>';
    echo 'Applied: ' . esc_html( $app->created_at ) . '<br><br>';
}
?>
```

### Example 4: Programmatic Application Submission

```php
<?php
use JobBoardManager\Core\Database;

// Insert application
$app_id = Database::insert_application(
    123,                        // Job ID
    'Jane Doe',                 // Applicant name
    'jane@example.com',         // Email
    'https://example.com/resume.pdf'  // Resume URL
);

if ( is_wp_error( $app_id ) ) {
    echo 'Error: ' . $app_id->get_error_message();
} else {
    echo 'Application recorded: ' . $app_id;

    // Get count for this job
    $count = Database::get_applications_count_for_job( 123 );
    echo 'Total applications for this job: ' . $count;
}
?>
```

---

## Versioning

API Version: **v1**

URL: `/wp-json/jobboard/v1/`

---

## Support

For API issues:
1. Check response status code and error message
2. Verify authentication headers are correct
3. Ensure user has required capabilities
4. Check WordPress error logs
5. Review security guidelines in SECURITY_PERFORMANCE.md

---

For complete documentation, see [README.md](README.md).
