<?php
/**
 * WCIA Verify Base
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\Pub\WCIA\Verify;

class Base
{
	/** @var array<string, mixed> */
	protected array $doc = [];

	/** @var array<int, array{string, string}> */
	protected array $report = [];

	/**
	 * @param array<string, mixed> $doc
	 */
	function __construct(array $doc)
	{
		$this->doc = $doc;
	}

	/**
	 * @param array<int, array{string, string}> $report
	 */
	function _echo_report(array $report) : void
	{
		echo '<table class="table table-sm table-borderless table-hover mb-0">';
		foreach ($report as $idx => $r) {
			echo '<tr>';
			printf('<td>%s</td>', $r[0]);
			printf('<td>%s</td>', $r[1]);
			echo '</tr>';
		}
		echo '</table>';
	}

	/**
	 * @return array{code: int, data: array<string, mixed>, meta: array<string, mixed>}
	 */
	function _get(string $url) : array
	{
		$url = trim($url);
		if ( ! preg_match('/^http/', $url)) {
			return [
				'code' => 400,
				'data' => [
					'body' => '',
				],
				'meta' => [
					'note' => 'Invalid Link; needs to start with <strong>http</strong>'
				]
			];
		}

		$req = _curl_init($url);
		curl_setopt($req, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($req, CURLOPT_MAXREDIRS, 2);
		curl_setopt($req, CURLOPT_TIMEOUT, 4);
		// Add Origin Header?
		curl_setopt($req, CURLOPT_HTTPHEADER, [
			sprintf('origin: https://pub.openthc.dev')
		]);
		$res_head = [];
		curl_setopt($req, CURLOPT_HEADERFUNCTION, function($req0, $head_line) use (&$res_head) {
			$idx = strpos($head_line, ':', 1);
			if ($idx >= 1) {
				$key = trim(strtolower(substr($head_line, 0, $idx)));
				$val = trim(substr($head_line, $idx + 1));
				$res_head[$key] = $val;
			} elseif ('HTTP' == substr($head_line, 0, 4)) {
				$res_head['HTTP'] = trim($head_line);
			}
			return strlen($head_line);
		});
		$res = curl_exec($req);
		$inf = curl_getinfo($req);

		return [
			'code' => intval($inf['http_code']),
			'data' => [
				'head' => $res_head,
				'body' => (is_string($res) ? $res : ''),
			],
			'meta' => $inf,
		];
	}

	/**
	 * @return array{string, string}
	 */
	function _report_fail(string $c, string $m) : array
	{
		return [ $c, sprintf('<div class="text-danger fw-bold">%s</div>', $m) ];
	}

	/**
	 * @return array{string, string}
	 */
	function _report_good(string $c, string $m) : array
	{
		return [ $c, sprintf('<div class="text-success">%s</div>', $m) ];
	}

	/**
	 * @return array{string, string}
	 */
	function _report_info(string $c, string $m) : array
	{
		return [ $c, $m ];
	}

	/**
	 * @return array{string, string}
	 */
	function _report_warn(string $c, string $m) : array
	{
		return [ $c, sprintf('<div class="text-warning">%s</div>', $m) ];
	}


}
