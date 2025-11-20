<?php
return array (
  'debug' => true,
  'sendgrid' => 
  array (
    'api_key' => '',
    'from_email' => 'mycourtconnect@gmail.com',
    'from_name' => 'MyCourtConnect',
  ),
  'use_sendgrid_api' => false,
  'smtp' => 
  array (
    'host' => 'smtp.gmail.com',
    'username' => 'mycourtconnect@gmail.com',
    'password' => 'gavd ztal ywkw psfd',
    'port' => 587,
    'secure' => 'tls',
    'auth' => true,
  ),
  'allow_mail_fallback' => true,
  'email_timeout' => 30,
  'force_simple_smtp' => true,
  'alternative_smtp' => 
  array (
    'local' => 
    array (
      'host' => 'localhost',
      'port' => 25,
      'secure' => false,
      'username' => '',
      'password' => '',
      'from_email' => 'noreply@localhost',
    ),
  ),
  'company_info' => 
  array (
    'name' => 'MyCourtConnect (Pvt) Ltd',
    'address' => 'No. 45/2, Galle Road',
    'city' => 'Colombo 03',
    'postal_code' => '00300',
    'country' => 'Sri Lanka',
    'phone' => '+94-11-234-5678',
    'support_email' => 'support@mycourtconnect.local',
    'registration' => 'PV 12345 (Registered in Sri Lanka)',
  ),
);
