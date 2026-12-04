<?php
/**
 * OpenTHC Pub Base Controller
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\Pub\Controller;

use OpenTHC\Sodium;
use Psr\Http\Message\ServerRequestInterface;

class Base extends \OpenTHC\Controller\Base
{
	/**
	 * Get Auth Params - decryptClientAuthData()
	 *
	 * @return array{code: int, data: mixed, meta: array<string, string>}
	 */
	function authClientVerify(ServerRequestInterface $REQ) : array
	{
		$x = $REQ->getHeaderLine('authorization');
		if (empty($x)) {
			return [
				'code' => 400,
				'data' => null,
				'meta' => [ 'note' => 'Invalid Request [PCB-024]' ],
			];
		}

		if ( ! preg_match('/^OpenTHC\s+([\w\-]{43}).([\w\-]{128,512})$/', $x, $m)) {
			return [
				'code' => 400,
				'data' => null,
				'meta' => [ 'note' => 'Invalid Request [PCB-033]' ]
			];
		}
		$client_pk = $m[1];
		$client_auth = Sodium::b64decode($m[2]);

		// Decrypt This with the The API-Client-Public Key
		$client_auth = Sodium::decrypt($client_auth, \OpenTHC\Config::get('openthc/pub/secret'), $client_pk);
		if (empty($client_auth)) {
			return [
				'code' => 401,
				'data' => null,
				'meta' => [ 'note' => 'Invalid Request [PCB-046]' ]
			];
		}
		$client_auth = json_decode($client_auth);
		if (empty($client_auth)) {
			return [
				'code' => 401,
				'data' => null,
				'meta' => [ 'note' => 'Invalid Request [PCB-053]' ]
			];
		}

		// Do I trust this PK? That's a Lookup Somewhere
		// $mode = \OpenTHC\Config::get('openthc/pub/profile');
		// switch ($mode) {
		// 	case 'create':
		// 		// Allow (only on Profiel Create Request)
		// 		break;
		// 	case 'verify':
		// 		// Do Lookup
		// 		break;
		// }
		// $rdb = _rdb();
		// $key = sprintf('/pub/profile/%s', $client_pk);
		// $chk = $rdb->get($key);
		// if (empty($chk)) {
		// 	$dbc = _dbc();
		// 	$chk = $dbc->fetchRow('SELECT * FROM profile WHERE id = :pk', [
		// 		':pk' => $client_pk
		// 	]);
		// }
		// if (empty($chk)) {
		// 	return [
		// 		'code' => 401,
		// 		'data' => null,
		// 		'meta' => [ 'note' => 'Invalid Profile [PCB-071]' ]
		// 	];
		// }

		return [
			'code' => 200,
			'data' => $client_auth,
			'meta' => [],
		];

	}

	/**
	 * The first entry of the Accept header, lower-cased
	 */
	function getWantType(ServerRequestInterface $REQ) : string
	{
		$want_list = explode(',', $REQ->getHeaderLine('accept'));
		return strtolower(trim($want_list[0]));
	}

	/**
	 * The media-type of the request Content-Type header (no parameters), lower-cased
	 */
	function getContentType(ServerRequestInterface $REQ) : string
	{
		$type_list = explode(';', $REQ->getHeaderLine('content-type'), 2);
		return strtolower(trim($type_list[0]));
	}

	/**
	 *
	 */
	function getCache(string $key) : mixed
	{
		$rdb = _rdb();
		$val = $rdb->get($key);
		if ( ! is_string($val)) {
			return null;
		}
		return json_decode($val);
	}

	/**
	 *
	 */
	function setCache(string $key, mixed $val) : void
	{
		if ( ! is_string($val)) {
			$val = json_encode($val);
		}

		$rdb = _rdb();
		// $rdb->set($key, $val, [ 'ttl' => 240 ]);
	}


}
