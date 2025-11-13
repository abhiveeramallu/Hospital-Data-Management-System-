# Hospital Data Management System (HDMS)

A comprehensive web-based Hospital Data Management System designed to manage patient records, appointments, billing, and medical tests in a hospital setting.

## Features

- **Patient Management**: Add, view, and manage patient records
- **Appointment Scheduling**: Schedule and track patient appointments
- **Billing System**: Generate and manage patient bills
- **Pharmacy Management**: Handle medication dispensing and inventory
- **Laboratory Tests**: Order and track diagnostic tests
- **Triage System**: Patient assessment and prioritization
- **Staff Management**: Manage hospital staff and their roles
- **Reporting**: Generate reports and view hospital statistics

## Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Web browser with JavaScript enabled

## Installation

1. Clone the repository to your web server's root directory
2. Import the database schema from `database/hospital_db.sql` to your MySQL server
3. Configure the database connection in `config.php`
4. Access the application through your web browser

## Configuration

Edit the `config.php` file to set up your database connection:

```php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'your_username');
define('DB_PASSWORD', 'your_password');
define('DB_NAME', 'hospital_db');
```

## Usage

1. Access the login page and enter your credentials
2. Navigate through the dashboard to access different modules
3. Use the sidebar menu to switch between different sections

## File Structure

- `admin_management.php` - Admin user management
- `billing.php` - Billing and invoicing system
- `billing_form.php` - Billing form interface
- `config.php` - Database and system configuration
- `diagnosis.php` - Patient diagnosis management
- `final_review.php` - Final medical review system
- `index.php` - Main entry point and login
- `logout.php` - User logout handler
- `medication.php` - Medication management
- `order_test.php` - Laboratory test ordering
- `patients.php` - Patient records management
- `pharmacy_despensing_form.php` - Medication dispensing form
- `pharmacy_dispence_list.php` - List of dispensed medications
- `prescribe_test.php` - Test prescription system
- `record_results.php` - Test results recording
- `reporting.php` - Reporting and analytics
- `revenue.php` - Revenue tracking
- `staff.php` - Staff management
- `style.css` - Main stylesheet
- `tests.php` - Test management
- `triage.php` - Patient triage system

## Security

- Always keep the application updated
- Change default credentials after installation
- Restrict access to sensitive files
- Regularly backup the database

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.
