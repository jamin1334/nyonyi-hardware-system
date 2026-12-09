<?php
declare(strict_types=1);
// Local XAMPP defaults. For a shop deployment, set a strong MariaDB password here.
const HS_DB_HOST = '127.0.0.1';
const HS_DB_NAME = 'hardware_shop';
const HS_DB_USER = 'root';
const HS_DB_PASS = '';
// Register a public-client app in Microsoft Entra and paste its Application (client) ID here.
// Do not paste a client secret into this browser application.
const HS_ONEDRIVE_CLIENT_ID = '';
const HS_ONEDRIVE_TENANT = 'common';
// Keep database exports, OAuth tokens and generated backups OUTSIDE htdocs.
const HS_PRIVATE_DIR = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'hardware-shop-private';
