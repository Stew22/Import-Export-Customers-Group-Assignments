# CB User Manager ELITE — Import/Export Customer Group Assignments

Database inspector and CSV importer for CommerceBuild customer group assignments. Fetch live group IDs from your database, prepare a CSV, and bulk-assign customers to groups with a terminal-style console interface.

## Features

- **Live Group Inspector** — One-click AJAX call fetches all group IDs and names from `wp_cfw_groups` (or the detected groups table) and displays them in a styled console
- **CSV Import** — Upload a CSV mapping customers to group names; processed in batches of 20 to avoid server timeouts
- **Dry-Run Mode** — Simulate the entire import without writing any data; review the full console output before committing
- **Batch Processing** — Automatically chains AJAX requests for large CSV files without manual pagination
- **Flexible Column Mapping** — Supports `email` and `group_name` column headers; group names are matched case-insensitively against the inspector output
- **Nonce-Protected** — All AJAX endpoints are secured with WordPress nonces

## Requirements

- WordPress 5.8+
- PHP 7.4+
- CommerceBuild / CFW plugin (provides `wp_cfw_groups` and `wp_cfw_user_groups` tables)

## Installation

1. Upload the `Import-Export-Customers-Group-Assignments` folder to `/wp-content/plugins/`
2. Activate via **Plugins → Installed Plugins**
3. Navigate to **CB Elite** in the WordPress admin menu

## Usage

### 1. Inspect Available Groups
Click **FETCH GROUP IDs FROM DB** to load all groups into the console panel.

### 2. Prepare Your CSV
```csv
email,group_name
customer@example.com,Wholesale
retailer@example.com,Retail VIP
```

Use the exact group names shown in the console.

### 3. Run the Import
1. Select your CSV file
2. Enable **DRY RUN** for a safe preview
3. Click **EXECUTE** to process assignments
4. Review the console log; re-run without Dry Run to commit

## CSV Requirements

| Column | Required | Description |
|--------|----------|-------------|
| `email` | Yes | Customer's WordPress user email |
| `group_name` | Yes | Exact group name from the DB inspector |

## Author

Domonique Dantu
