<?php
/**
 * VariantTrack - configuration générale.
 * Adaptez uniquement les constantes DB_* si votre MySQL XAMPP a un mot de passe.
 */
const APP_NAME = 'VariantTrack';
const APP_VERSION = '1.0.0';

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'varianttrack';
const DB_USER = 'root';
const DB_PASS = '';

const ASSEMBLY      = 'GRCh38';
const ENSEMBL_BASE  = 'https://rest.ensembl.org';
const NCBI_BASE     = 'https://eutils.ncbi.nlm.nih.gov/entrez/eutils';
const GNOMAD_URL    = 'https://gnomad.broadinstitute.org/api';
const GNOMAD_DATASET = 'gnomad_r4';
const API_TIMEOUT   = 12;
const CACHE_TTL     = 86400;
const SSL_VERIFY    = true;

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024;
const MAX_FAILED_LOGINS = 5;
const LOCK_MINUTES = 10;
const MAX_VCF_VARIANTS = 2000;

date_default_timezone_set('Africa/Casablanca');
mb_internal_encoding('UTF-8');

$__root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$__base = ($__doc !== '' && stripos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_URL', rtrim($__base, '/'));
define('ROOT_PATH', $__root);
unset($__root, $__doc, $__base);
