<?php
/**
 * Test System
 *
 * SPDX-License-Identifier: GPL-3.0-only
 */

declare(strict_types=1);

namespace OpenTHC\Pub\Test;

class Config_Test extends Base
{
	/**
	 *
	 */
	function test_config() : void
	{
		$key_list = [];
		$key_list[] = 'database/pub';
		$key_list[] = 'redis';
		$key_list[] = 'openthc/pub';

		foreach ($key_list as $key) {
			$x = \OpenTHC\Config::get($key);
			$this->assertNotEmpty($x, sprintf('Missing Config: %s', $key));
		}
	}

}
