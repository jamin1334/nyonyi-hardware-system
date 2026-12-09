<?php
// Copy the database settings into config.php. Never upload real credentials or OAuth tokens to a public repository.
const HS_DB_HOST = '127.0.0.1';
const HS_DB_NAME = 'hardware_shop';
const HS_DB_USER = 'hardware_shop_app';
const HS_DB_PASS = 'CHANGE-THIS-TO-A-LONG-RANDOM-PASSWORD';
const HS_ONEDRIVE_CLIENT_ID = 'YOUR-MICROSOFT-ENTRA-APPLICATION-CLIENT-ID';
const HS_ONEDRIVE_TENANT = 'common';
const HS_PRIVATE_DIR = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'hardware-shop-private';
