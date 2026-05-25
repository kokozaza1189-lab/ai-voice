<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Default Controller
|--------------------------------------------------------------------------
*/
$route['default_controller'] = 'auth';

/*
|--------------------------------------------------------------------------
| 404 Override
|--------------------------------------------------------------------------
*/
$route['404_override'] = '';

/*
|--------------------------------------------------------------------------
| Translate URI Dashes
|--------------------------------------------------------------------------
*/
$route['translate_uri_dashes'] = FALSE;

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/
$route['login']    = 'auth/login';
$route['register'] = 'auth/register';
$route['logout']   = 'auth/logout';

/*
|--------------------------------------------------------------------------
| App Page Routes
|--------------------------------------------------------------------------
*/
$route['dashboard']          = 'dashboard/index';
$route['upload']             = 'upload/wizard';
$route['project/(:num)']     = 'project/detail/$1';

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/
$route['api/auth/(:any)']     = 'api/auth/$1';
$route['api/upload']          = 'api/upload';
$route['api/script_styles']   = 'api/script_styles';
$route['api/analyze']         = 'api/analyze';
$route['api/voices']          = 'api/voices';
$route['api/tts']             = 'api/tts';
$route['api/merge']           = 'api/merge';
$route['api/export']          = 'api/export';
$route['api/projects/(:any)'] = 'api/projects/$1';
$route['api/projects']        = 'api/projects';
$route['api/subtitle/(:any)']     = 'api/subtitle/$1';
$route['api/subtitle']            = 'api/subtitle';
$route['api/voice_clone/(:any)']  = 'api/voice_clone/$1';
$route['api/voice_clone']         = 'api/voice_clone';
