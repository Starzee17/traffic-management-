
Quick Reference Guide
🚀 Getting Started in 2 Minutes
# 1. Place project in web directory

# 2. Import database.sql

# 3. Open http://localhost/traffic-management

# 4. Login: admin / admin123
🔑 Default Credentials
Username: admin
Password: admin123
Role: Administrator
📁 Key Files Quick Access
File	Purpose	Location
Database Config	Connection settings	config.php
Database Schema	Table structure	database.sql
Main Dashboard	Dashboard page	dashboard.php
Login Page	Authentication	login.php
Main Styles	CSS styling	css/style.css
Dashboard JS	Interactive features	js/main.js
Congestion API	Get traffic data	api/congestion.php
Incidents API	Incident CRUD	api/incidents.php
🎨 Common CSS Classes
/* Buttons */

.btn                    /* Base button */

.btn-primary           /* Blue button */

.btn-sm                /* Small button */

.btn-block             /* Full width */


/* Cards */

.dashboard-card        /* Main card container */

.stat-card            /* Statistics card */

.incident-card        /* Incident display card */


/* Status Badges */

.congestion-low       /* Green - low traffic */

.congestion-moderate  /* Orange - moderate */

.congestion-high      /* Red - high traffic */

.congestion-severe    /* Dark red - severe */


/* Layouts */

.app-container        /* Main app wrapper */

.sidebar              /* Side navigation */

.main-content         /* Content area */

.content-wrapper      /* Inner content */


/* Forms */

.form-group           /* Form field wrapper */

.form-select          /* Dropdown select */
🔌 API Quick Reference
Get Congestion Data
fetch('api/congestion.php')

  .then(res => res.json())

  .then(data => console.log(data));
Get Incidents
fetch('api/incidents.php')

  .then(res => res.json())

  .then(data => console.log(data));
Create Incident
fetch('api/incidents.php', {

  method: 'POST',

  headers: {'Content-Type': 'application/json'},

  body: JSON.stringify({

    incident_type: 'accident',

    severity: 'high',

    description: 'Description here',

    intersection_id: 1

  })

})

.then(res => res.json())

.then(data => console.log(data));
🗄️ Database Quick Queries
Get All Active Intersections
SELECT * FROM intersections WHERE status = 'online';
Get Recent Incidents
SELECT * FROM traffic_incidents

WHERE status = 'active'

ORDER BY created_at DESC

LIMIT 10;
Get Congestion by Intersection
SELECT i.name, cd.congestion_level, cd.vehicle_count

FROM congestion_data cd

JOIN intersections i ON cd.intersection_id = i.id

WHERE cd.timestamp > DATE_SUB(NOW(), INTERVAL 10 MINUTE)

ORDER BY cd.timestamp DESC;
Create New User
INSERT INTO users (username, password, full_name, email, role)

VALUES ('newuser', '$2y$10$...', 'User Name', 'email@example.com', 'viewer');
Update Incident Status
UPDATE traffic_incidents

SET status = 'resolved'

WHERE id = 1;
🔧 PHP Helper Functions
Check if User is Logged In
if (isLoggedIn()) {

    // User is authenticated

}
Require Login
requireLogin(); // Redirects if not logged in
Check User Role
if (hasRole('admin')) {

    // User is admin

}
Sanitize Input
$clean = sanitize($_POST['input']);
JSON Response
jsonResponse(['success' => true, 'data' => $data]);
Get Database Connection
$db = Database::getInstance()->getConnection();
🎯 Common Tasks
Add a New Page
Create newpage.php
Add this template:
<?php

require_once 'config.php';

requireLogin();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>New Page - <?php echo APP_NAME; ?></title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

    <div class="app-container">

        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">

            <?php include 'includes/header.php'; ?>

            <div class="content-wrapper">

                <!-- Your content here -->

            </div>

        </main>

    </div>

    <script src="js/main.js"></script>

</body>

</html>
Add to includes/sidebar.php
Add API Endpoint
Create api/yourapi.php
Use this template:
<?php

header('Content-Type: application/json');

require_once '../config.php';


try {

    $db = Database::getInstance()->getConnection();


    // Your logic here


    jsonResponse(['success' => true, 'data' => $result]);

} catch (Exception $e) {

    jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);

}

?>
Add Database Table
Edit database.sql
Add CREATE TABLE statement
Re-import or run migration
Update relevant PHP files
Change Theme Colors
Edit css/style.css:

:root {

    --primary: #your-color;

    --bg-primary: #your-bg;

    /* etc. */

}
🐛 Debugging Tips
Enable PHP Errors
Add to config.php:

ini_set('display_errors', 1);

error_reporting(E_ALL);
Check Database Connection
$db = Database::getInstance()->getConnection();

if ($db->connect_error) {

    die("Connection failed: " . $db->connect_error);

}

echo "Connected successfully";
View JavaScript Console
Press F12
Go to Console tab
Check for errors
Test API Endpoint
curl http://localhost/traffic-management/api/congestion.php
📱 Responsive Breakpoints
/* Mobile */

@media (max-width: 768px) {

    .sidebar { transform: translateX(-100%); }

    .main-content { margin-left: 0; }

}


/* Tablet */

@media (max-width: 1024px) {

    .dashboard-grid { grid-template-columns: 1fr; }

}
🔒 Security Checklist
 Change default admin password
 Use prepared statements (already done)
 Sanitize all inputs (already done)
 Enable HTTPS in production
 Set secure database password
 Disable error display in production
 Enable CSRF protection
 Regular security audits
 Keep software updated
 Implement rate limiting
🚀 Performance Tips
Database
-- Add indexes for better performance

CREATE INDEX idx_timestamp ON congestion_data(timestamp);

CREATE INDEX idx_intersection ON traffic_sensors(intersection_id);
PHP
// Enable opcode caching in php.ini

opcache.enable=1

opcache.memory_consumption=128
JavaScript
// Debounce search input

let timeout;

input.addEventListener('keyup', () => {

    clearTimeout(timeout);

    timeout = setTimeout(() => search(), 300);

});
📊 Sample Data
Insert Sample Intersection
INSERT INTO intersections (name, latitude, longitude, address, priority_level)

VALUES ('Test St & Main Ave', 40.7580, -73.9855, '123 Test Street', 2);
Insert Sample Incident
INSERT INTO traffic_incidents (intersection_id, incident_type, severity, description, reported_by)

VALUES (1, 'accident', 'high', 'Multi-vehicle collision', 1);
Insert Sample Congestion Data
INSERT INTO congestion_data (intersection_id, congestion_level, vehicle_count, average_speed, wait_time)

VALUES (1, 'high', 245, 18.2, 90);
🎓 Learning Resources
PHP: https://www.php.net/manual/
MySQL: https://dev.mysql.com/doc/
JavaScript: https://developer.mozilla.org/
Chart.js: https://www.chartjs.org/docs/
CSS: https://web.dev/learn/css/
💡 Useful Commands
# Start MySQL

mysql.server start


# Access MySQL

mysql -u root -p


# Check Apache status

sudo systemctl status apache2


# Restart Apache

sudo systemctl restart apache2


# View Apache logs

tail -f /var/log/apache2/error.log


# Check PHP version

php -v


# Find PHP.ini location

php --ini
📞 Support
Check README.md for detailed docs
Review code comments
Check browser console (F12)
Check Apache error logs
Test with different browsers
Quick Tip: Keep this reference handy while developing!