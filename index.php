<?php
/**
 * CodeIgniter 3 — Front Controller
 *
 * Download CI3 from:
 * https://github.com/bcit-ci/CodeIgniter/archive/refs/tags/3.1.13.zip
 *
 * Extract so you have:
 *   ai-voice/system/       (CI3 core — ~2MB)
 *   ai-voice/application/  (this app)
 */

/*
|---------------------------------------------------------------
| APPLICATION ENVIRONMENT
|---------------------------------------------------------------
| You can load different configurations depending on your
| current environment. Setting the environment also influences
| things like logging and error reporting.
|
| This can be set to anything, but default usage is:
|   development  - error_reporting(-1) + display_errors = 1
|   testing      - same as production
|   production   - error_reporting off
*/
define('ENVIRONMENT', isset($_SERVER['CI_ENV']) ? $_SERVER['CI_ENV'] : 'testing');

/*
|---------------------------------------------------------------
| ERROR REPORTING
|---------------------------------------------------------------
*/
switch (ENVIRONMENT) {
    case 'development':
        // Suppress E_DEPRECATED and E_STRICT (CI3 has many in PHP 8.x)
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE);
        ini_set('display_errors', 1);
        break;

    case 'testing':
    case 'production':
        ini_set('display_errors', 0);
        if (version_compare(PHP_VERSION, '5.3', '>=')) {
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
        } else {
            error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_USER_NOTICE);
        }
        break;

    default:
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'The application environment is not set correctly.';
        exit(1); // EXIT_ERROR
}

/*
|---------------------------------------------------------------
| SYSTEM DIRECTORY NAME
|---------------------------------------------------------------
| This variable must contain the name of your "system" directory.
| Set to a full path to avoid having to rely on PHP include path.
*/
$system_path = 'system';

/*
|---------------------------------------------------------------
| APPLICATION DIRECTORY NAME
|---------------------------------------------------------------
| If you want this front controller to use a different "application"
| directory than the default one you can set its name here. The directory
| can also be renamed or relocated anywhere on your server. If you do,
| use an absolute (full) server path.
| For more info please see the user guide:
| https://codeigniter.com/userguide3/
*/
$application_folder = 'application';

/*
|---------------------------------------------------------------
| VIEW DIRECTORY NAME
|---------------------------------------------------------------
| If you want to move the view directory out of the application
| directory, set the path to it here. The directory can be renamed
| and relocated anywhere on your server. If blank, it will default
| to the standard location inside your application directory.
| If you do move this, use an absolute (full) server path.
*/
$view_folder = '';


/*
| ---------------------------------------------------------------
| MOVING AWAY FROM /index.php
| ---------------------------------------------------------------
| If you are using an .htaccess file to remove the need for "index.php"
| in the URI, and your server supports it, leave this variable empty.
*/
// Defined in application/config/config.php: $config['index_page'] = '';

// ============================================================
// END OF USER CONFIGURABLE SETTINGS.  DO NOT EDIT BELOW THIS LINE
// ============================================================

/*
|---------------------------------------------------------------
| RESOLVE THE SYSTEM PATH
|---------------------------------------------------------------
*/
if (defined('STDIN')) {
    chdir(dirname(__FILE__));
}

if (($_temp = realpath($system_path)) !== FALSE) {
    $system_path = $_temp . DIRECTORY_SEPARATOR;
} else {
    // Ensure there's a trailing slash
    $system_path = rtrim($system_path, '/\\') . DIRECTORY_SEPARATOR;
}

// Is the system path correct?
if (!is_dir($system_path)) {
    header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
    echo '<h2>HyperShorts — Setup Required</h2>';
    echo '<p>The CodeIgniter 3 <strong>system/</strong> folder was not found.</p>';
    echo '<p>Please download CI3 and place the <code>system/</code> folder here:</p>';
    echo '<pre>C:/MAMP/htdocs/ai-voice/system/</pre>';
    echo '<p>Download: <a href="https://github.com/bcit-ci/CodeIgniter/archive/refs/tags/3.1.13.zip">CodeIgniter 3.1.13 (GitHub)</a></p>';
    echo '<p>Or run: <a href="/ai-voice/setup.php">/ai-voice/setup.php</a></p>';
    exit(3); // EXIT_CONFIG
}

/*
|---------------------------------------------------------------
| DEFINE APPLICATION CONSTANTS
|---------------------------------------------------------------
*/
define('SELF',        pathinfo(__FILE__, PATHINFO_BASENAME));
define('BASEPATH',    $system_path);
define('FCPATH',      dirname(__FILE__) . DIRECTORY_SEPARATOR);
define('SYSDIR',      basename(BASEPATH));

// The path to the "application" directory
if (is_dir($application_folder)) {
    if (($_temp = realpath($application_folder)) !== FALSE) {
        $application_folder = $_temp . DIRECTORY_SEPARATOR;
    } else {
        $application_folder = rtrim($application_folder, '/\\') . DIRECTORY_SEPARATOR;
    }
    define('APPPATH', $application_folder);
} else {
    if (!is_dir(BASEPATH . $application_folder . DIRECTORY_SEPARATOR)) {
        header('HTTP/1.1 503 Service Unavailable.', TRUE, 503);
        echo 'Your application folder path does not appear to be set correctly. Please open the following file and correct this: '.pathinfo(__FILE__, PATHINFO_BASENAME);
        exit(3); // EXIT_CONFIG
    }
    define('APPPATH', BASEPATH . $application_folder . DIRECTORY_SEPARATOR);
}

// The path to the "views" directory
if (!isset($view_folder[0]) && is_dir(APPPATH . 'views' . DIRECTORY_SEPARATOR)) {
    $view_folder = APPPATH . 'views';
}

if (isset($view_folder[0])) {
    if (($_temp = realpath($view_folder)) !== FALSE) {
        $view_folder = $_temp . DIRECTORY_SEPARATOR;
    } else {
        $view_folder = rtrim($view_folder, '/\\') . DIRECTORY_SEPARATOR;
    }
    define('VIEWPATH', $view_folder);
} else {
    define('VIEWPATH', APPPATH . 'views' . DIRECTORY_SEPARATOR);
}

/*
|---------------------------------------------------------------
| LOAD THE BOOTSTRAP FILE
|---------------------------------------------------------------
| And away we go...
*/
require_once BASEPATH . 'core/CodeIgniter.php';
