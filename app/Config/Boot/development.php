<?php

// 1. Define CI_DEBUG to prevent the Logger crash
defined('CI_DEBUG') || define('CI_DEBUG', true);

// 2. Force Error Display, BUT HIDE DEPRECATION WARNINGS
// This stops the "wall of text" from breaking your JSON/Tables
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);