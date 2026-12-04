<?php
/**
 * OpenTHC Pub Main Entrypoint
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

use OpenTHC\Pub\Controller\Home;
use OpenTHC\Pub\Controller\Message;
use OpenTHC\Pub\Controller\Profile;
use OpenTHC\Pub\Controller\WCIA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

header('cache-control: no-store'); //no-cache, must-revalidate');
header('content-language: en');

require_once(dirname(__DIR__) . '/boot.php');

set_error_handler('_eh', (E_ALL & ~ E_NOTICE));
set_exception_handler('_eh');

$app = \OpenTHC\App::factory();

$app->get('/', Home::class);
$app->get('/home', Home::class);
$app->get('/main', Home::class);
$app->get('/main.php', Home::class);

$app->get('/wcia', WCIA::class);
$app->post('/wcia', [ WCIA::class, 'post' ]);

// Show everyone my Public Key
$app->get('/pk', function(ServerRequestInterface $REQ, ResponseInterface $RES, array $ARG) : ResponseInterface {
	$RES->getBody()->write((string)\OpenTHC\Config::get('openthc/pub/public'));
	return $RES->withHeader('content-type', 'text/plain; charset=utf-8');
});

// Profile?
// Return a List of Objects under this PK if authorized
// or return info about this registered PK (maybe)
$app->get('/{pk:[\w\-]{43}}', Profile::class);

// Update this Public Profile for this PK
// POST JSON and it's encrypted, with the SK for the indicated PK
$app->map(['POST','PUT'], '/{pk:[\w\-]{43}}', [ Profile::class, 'update' ]);
$app->delete('/{pk:[\w\-]{43}}', [ Profile::class, 'delete' ]);

// Profile Messages
$profile_message_path = '/{pk:[\w\-]{43}}/{message_pk:[\w\-]{43}}/{path:[\w\-\.]{4,64}}';
$app->get($profile_message_path, [ Profile::class, 'message_get' ]);
$app->map(['POST','PUT'], $profile_message_path, [ Profile::class, 'message_put' ]);
$app->delete($profile_message_path, [ Profile::class, 'message_del' ]);


// Message
$message_path = '/{pk:[\w\-]{43}}/{path:[\w\-\.]{4,64}}';
$app->get($message_path, [ Message::class, 'get' ]);
$app->map(['POST','PUT'], $message_path, [ Message::class, 'put' ]);
$app->delete($message_path, [ Message::class, 'del' ]);

$app->run();

exit(0);
