<?php
/**
 * WCIA Tools
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\Pub\Controller;

use OpenTHC\HTTP\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UploadedFileInterface;

class WCIA extends Base
{
	/**
	 * @param ServerRequestInterface $REQ
	 * @param Response $RES
	 * @param array<string, string> $ARG
	 */
	function __invoke($REQ, $RES, $ARG) : ResponseInterface
	{
		$data = [];
		$data['page_title'] = 'WCIA Validator';

		$RES->getBody()->write($this->render('wcia.php', $data));

		return $RES;
	}

	/**
	 * Fetch the Document and Analyse
	 *
	 * The verify routines echo HTML, so buffer it and return as the response body
	 *
	 * @param array<string, string> $ARG
	 */
	function post(ServerRequestInterface $REQ, Response $RES, array $ARG) : ResponseInterface
	{
		ob_start();
		try {
			$this->_post($REQ);
		} finally {
			$html = (string)ob_get_clean();
		}

		$RES->getBody()->write($html);

		return $RES->withHeader('content-type', 'text/html; charset=utf-8');
	}

	/**
	 * Output (echo) the Analysis HTML
	 */
	protected function _post(ServerRequestInterface $REQ) : void
	{
		$post = $REQ->getParsedBody();
		if ( ! is_array($post)) {
			$post = [];
		}

		// Prefer Link
		if ( ! empty($post['wcia-link'])) {

			$url = trim((string)$post['wcia-link']);
			if ( ! preg_match('/^http/', $url)) {
				echo $this->_alert_fail('Invalid Link; needs to start with <strong>http</strong>');
				return;
			}

			$req = _curl_init($url);
			curl_setopt($req, CURLOPT_FOLLOWLOCATION, true);
			curl_setopt($req, CURLOPT_MAXREDIRS, 2);
			curl_setopt($req, CURLOPT_TIMEOUT, 8);
			// Add Origin Header?
			// curl_setopt($req, CURLOPT_HTTPHEADER, [
			// 	sprintf('origin: https://%s')
			// ]);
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

			$x = [];
			if ( ! empty($inf['redirect_count'])) {
				$x[] = sprintf('Redirected to <code>%s</code>', __h($inf['url']));
			}
			if ( ! empty($inf['total_time'])) {
				$x[] = sprintf('Time: %0.3fs', $inf['total_time']);
			}
			$x = implode('; ', $x);

			echo '<h2 class="text-bg-primary rounded p-1">';
			echo 'HTTP Result';
			// echo ' <button data-toggle="collapse" data-target="#http-header-wrap" id="http-header-frob" type="button">Show</button>';
			echo '</h2>';
			echo '<div class="" id="http-header-wrap">';
			echo '<table class="table table-sm">';
			printf('<tr><td>%s</td><td>%s</td></tr>', __h($res_head['HTTP'] ?? ''), $x);
			unset($res_head['HTTP']);

			ksort($res_head);
			foreach ($res_head as $k => $v) {
				echo '<tr>';
				printf('<td>%s</td>', __h($k));
				// ')"$k: $v\n";
				switch ($k) {
				case 'content-disposition':
				case 'content-type':
				case 'set-cookie': // Not Really Needed
				default:
					printf('<td>%s</td>', __h($v));
				}
				echo '</tr>';
			}
			echo '</table>';
			echo '</div>';
			// echo '<pre>' . __h(json_encode($inf, JSON_PRETTY_PRINT)) . '</pre>';

			if ( ! is_string($res)) {
				echo $this->_alert_fail(sprintf('Request Failed: %s', __h(curl_error($req))));
				return;
			}

			$res_type = $res_head['content-type'] ?? '';
			$res_type = strtolower(trim(explode(';', $res_type, 2)[0]));
			switch ($res_type) {
			case 'application/json':

				$doc = json_decode($res, true);
				if (empty($doc)) {
					// $x = json_last_error_msg();
					echo $this->_alert_fail('Invalid JSON Data');
					return;
				}
				if ( ! is_array($doc)) {
					echo $this->_alert_fail('Invalid JSON Data');
					return;
				}

				$doc['@origin'] = $url;
				$this->verify_wcia_data($doc);

				break;
			case 'application/pdf':
				$pdf_b64 = base64_encode($res);
				echo '<iframe';
				echo ' style="height: 50vh; width: 100%;"';
				printf(' src="data:application/pdf;base64,%s"', $pdf_b64);
				echo '></iframe>';
				break;
			default:
				$x = sprintf('Invalid Content Type: <strong>%s</strong>.', __h($res_head['content-type'] ?? ''));
				echo $this->_alert_fail($x);
			}

			return;
		}

		$file_list = $REQ->getUploadedFiles();
		$file = $file_list['wcia-file'] ?? null;
		if (($file instanceof UploadedFileInterface) && (UPLOAD_ERR_OK == $file->getError())) {

			$type = $file->getClientMediaType();
			$data = (string)$file->getStream();
			// Do Stuff
			$data = json_decode($data, true);
			if (empty($data)) {
				echo $this->_alert_fail('Invalid Data File');
				return;
			}
		}

		echo $this->_alert_fail('Invalid Link or File');

	}

	function _alert_fail(string $h) : string
	{
		return sprintf('<div class="alert alert-danger">%s</div>', $h);
	}

	/**
	 * @param array<string, mixed> $doc
	 */
	function verify_wcia_data(array $doc) : void
	{
		unset($doc['@contact']);

		echo '<h2 class="text-bg-success rounded p-1">WCIA Data</h2>';
		$x = strtoupper((string)($doc['document_name'] ?? ''));
		unset($doc['document_name']);
		switch ($x) {
		case 'WCIA LAB RESULT SCHEMA':
			$this->verify_wcia_data_lab($doc);
			break;
		case 'WCIA TRANSFER SCHEMA':
			$this->verify_wcia_data_b2b($doc);
			break;
		}
	}

	/**
	 * @param array<string, mixed> $doc
	 */
	function verify_wcia_data_b2b(array $doc) : void
	{
		$v = new \OpenTHC\Pub\WCIA\Verify\B2B($doc);
		$v->verify();
	}

	/**
	 * @param array<string, mixed> $doc
	 */
	function verify_wcia_data_lab(array $doc) : void
	{
		$v = new \OpenTHC\Pub\WCIA\Verify\Lab($doc);
		$v->verify();
	}
}
