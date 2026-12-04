#!/usr/bin/env php
<?php
/**
 * OpenTHC Docker Service Init
 */

_init_config();

// Bootstrap OpenTHC Service
$d = dirname(__DIR__);
require_once("$d/boot.php");

// Connect Database
$dbc_main = new \Edoceo\Radix\DB\SQL(getenv('OPENTHC_DSN_MAIN'));
$dbc_auth = new \Edoceo\Radix\DB\SQL(getenv('OPENTHC_DSN_AUTH'));

_upsert_this_service($dbc_main, $dbc_auth);

$dbc = new \Edoceo\Radix\DB\SQL(getenv('OPENTHC_DSN_PUB'));
// $dbc = new \Edoceo\Radix\DB\SQL(sprintf('sqlite:%s/var/pub.sqlite', __DIR__));

// $raw = sodium_crypto_box_keypair();
// $pk0 = sodium_crypto_box_publickey($raw);
// $sk0 = sodium_crypto_box_secretkey($raw);
// $pk0b64 = enb64($pk0);
// $sk0b64 = enb64($sk0);

// $dbc->query('CREATE TABLE account (id PRIMARY KEY, created_at TEXT DEFAULT CURRENT_TIMESTAMP, link, body, meta)');
$dbc->insert('profile', [
	'id' => \OpenTHC\Config::get('openthc/pub/public'),
	// 'link' => '/pk',
	'name' => 'OpenTHC Pub Public Key',
]);

// $dbc->query('CREATE TABLE message (id PRIMARY KEY, created_at TEXT DEFAULT CURRENT_TIMESTAMP, pk_source, pk_target, nonce, crypt)');

# sqlite3 $FILE <EOF
# CREATE TRIGGER update_at_now BEFORE INSERT UPDATE ON account
# BEGIN
# 	NEW.updated_at = now();
# END;
# EOF

# sqlite3 $FILE <EOF
# CREATE TRIGGER update_at_now BEFORE INSERT UPDATE ON message
# BEGIN
# 	NEW.updated_at = now();
# END;
# EOF

// chown(sprintf('%s/var/pub.sqlite', __DIR__), 'www-data');
// chgrp(sprintf('%s/var/pub.sqlite', __DIR__), 'www-data');


exit(0);

/**
 * Create Service Config File
 */
function _init_config()
{
	$cfg = [];

	$cfg['database'] = [
		'auth' => [
			'dsn' => getenv('OPENTHC_DSN_AUTH'),
			'hostname' => 'sql',
			'username' => 'openthc_auth',
			'password' => 'openthc_auth',
			'database' => 'openthc_auth',
		],
		'main' => [
			'dsn' => getenv('OPENTHC_DSN_MAIN'),
			'hostname' => 'sql',
			'username' => 'openthc_main',
			'password' => 'openthc_main',
			'database' => 'openthc_main',
		],
		'pub' => [
			// 'dsn' => getenv('OPENTHC_DSN_PUB'),
			'hostname' => 'sql',
			'username' => 'openthc_pub',
			'password' => 'openthc_pub',
			'database' => 'openthc_pub',
		],
	];

	// Redis
	$cfg['redis'] = [
		'hostname' => getenv('OPENTHC_REDIS_HOSTNAME'),
		'origin' => getenv('OPENTHC_REDIS_ORIGIN'),
	];

	// Statsd
	$cfg['statsd'] = [
		'origin' => getenv('OPENTHC_STATSD_ORIGIN'),
	];

	// OpenTHC Services
	$cfg['openthc'] = [
		'app' => [
			'origin' => getenv('OPENTHC_APP_ORIGIN'),
			'public' => getenv('OPENTHC_APP_PUBLIC'),
		],
		'b2b' => [
			'origin' => getenv('OPENTHC_B2B_ORIGIN'),
			'public' => getenv('OPENTHC_B2B_PUBLIC'),
		],
		'cre' => [
			'origin' => getenv('OPENTHC_CRE_ORIGIN'),
			'public' => getenv('OPENTHC_CRE_PUBLIC'),
		],
		'dir' => [
			'origin' => getenv('OPENTHC_DIR_ORIGIN'),
			'public' => getenv('OPENTHC_DIR_PUBLIC'),
		],
		'pos' => [
			'id' => getenv('OPENTHC_POS_ID'),
			'origin' => getenv('OPENTHC_POS_ORIGIN'),
			'public' => getenv('OPENTHC_POS_PUBLIC'),
		],
		'pub' => [
			'origin' => getenv('OPENTHC_PUB_ORIGIN'),
			'public' => getenv('OPENTHC_PUB_PUBLIC'),
			'secret' => getenv('OPENTHC_PUB_SECRET'),
		],
		'sso' => [
			'origin' => getenv('OPENTHC_SSO_ORIGIN'),
			'public' => getenv('OPENTHC_SSO_PUBLIC'),
			'scope' => 'contact company license profile cre pos',
			'oauth-client-id' => getenv('OPENTHC_PUB_ID'),
			'oauth-client-pk' => getenv('OPENTHC_PUB_PUBLIC'),
			'oauth-client-sk' => getenv('OPENTHC_PUB_SECRET'),
		]
	];

	// Config File v2
	$cfg_file = sprintf('%s/etc/config.yaml', dirname(__DIR__));
	yaml_emit_file($cfg_file, $cfg);

	// Config File v1
	$cfg_data = var_export($cfg, true);
	$cfg_text = sprintf("<?php\n// Generated File\n\nreturn %s;\n", $cfg_data);
	$cfg_file = sprintf('%s/etc/config.php', dirname(__DIR__));

	file_put_contents($cfg_file, $cfg_text);

}


/**
 *
 */
function _upsert_this_service($dbc_main, $dbc_auth)
{
	$arg = [];
	$arg[':s1'] = getenv('OPENTHC_PUB_ID');
	$arg[':c1'] = getenv('OPENTHC_ROOT_COMPANY_ID');
	$arg[':pk1'] = getenv('OPENTHC_PUB_PUBLIC');
	$arg[':sk1'] = getenv('OPENTHC_PUB_SECRET');

	$sql = <<<SQL
	INSERT INTO public.auth_service (id, company_id, created_at, stat, flag, name, code, hash, context_list)
	VALUES (:s1, :c1, '2014-04-20', 200, 0, 'OpenTHC/Demo/Pub', :pk1, :sk1, 'company contact license profile pub')
	ON CONFLICT (id) DO UPDATE SET
		company_id = EXCLUDED.company_id
		, code = EXCLUDED.code
		, hash = EXCLUDED.hash
	SQL;
	$dbc_auth->query($sql, $arg);

}
