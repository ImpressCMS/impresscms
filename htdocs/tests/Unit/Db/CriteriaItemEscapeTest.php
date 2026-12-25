<?php

declare(strict_types=1);

use Icms\Db\Criteria\Item;
use PHPUnit\Framework\TestCase;

final class CriteriaItemEscapeTest extends TestCase
{
	public function testQuotesAndBackslashesAreEscaped(): void
	{
		$item = new Item('uname', "O'Brien\\");

		$this->assertSame("uname = 'O\\'Brien\\\\'", $item->render());
	}

	public function testInjectionStaysInsideTheStringLiteral(): void
	{
		$item = new Item('uname', "' OR 1=1 -- ", 'LIKE');

		$this->assertSame("uname LIKE '\\' OR 1=1 --'", $item->render());
	}

	public function testInListIsLeftAsIs(): void
	{
		$item = new Item('uid', '(1, 2)', 'IN');

		$this->assertSame('uid IN (1, 2)', $item->render());
	}
}
