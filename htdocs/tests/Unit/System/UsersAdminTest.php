<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// constants that mainfile.php and include/constants.php normally provide
$icmsTestConstants = array(
	'ICMS_GROUP_ADMIN' => 1, 'ICMS_GROUP_USERS' => 2,
	'XOOPS_MATCH_START' => 0, 'XOOPS_MATCH_END' => 1, 'XOOPS_MATCH_EQUAL' => 2, 'XOOPS_MATCH_CONTAIN' => 3,
);
foreach ($icmsTestConstants as $icmsTestConstant => $icmsTestValue) {
	if (!defined($icmsTestConstant)) {
		define($icmsTestConstant, $icmsTestValue);
	}
}
unset($icmsTestConstants, $icmsTestConstant, $icmsTestValue);
require_once ICMS_ROOT_PATH . '/modules/system/language/english/admin/users.php';
require_once ICMS_ROOT_PATH . '/modules/system/admin/users/class/users.php';
require_once ICMS_ROOT_PATH . '/modules/system/admin/users/class/filter.php';

/**
 * The parts of the users administration that need no database
 */
final class UsersAdminTest extends TestCase
{
	public function testPasswordMustMatchConfirmation(): void
	{
		$this->assertSame(array(_AM_STNPDNM), SystemUsersHandler::checkPassword('secret-one', 'secret-two', 'jan', 'Jan'));
	}

	public function testPasswordIsRequired(): void
	{
		$this->assertSame(array(_AM_YMCACF), SystemUsersHandler::checkPassword('', '', 'jan', 'Jan'));
	}

	public function testPasswordMayNotContainTheLoginOrDisplayName(): void
	{
		$this->assertSame(array(_AM_BADPWD), SystemUsersHandler::checkPassword('myjanpass', 'myjanpass', 'jan', 'Someone'));
		$this->assertSame(array(_AM_BADPWD), SystemUsersHandler::checkPassword('xxPIETxx', 'xxPIETxx', 'login', 'piet'));
	}

	public function testPasswordMayNotBeTheReversedName(): void
	{
		$this->assertSame(array(_AM_BADPWD), SystemUsersHandler::checkPassword('naj', 'naj', 'jan', 'Jan'));
	}

	public function testGoodPasswordIsAccepted(): void
	{
		$this->assertSame(array(), SystemUsersHandler::checkPassword('c0rrect-h0rse', 'c0rrect-h0rse', 'jan', 'Jan'));
	}

	public function testWithoutGroupRightsANewUserGetsTheDefaultGroup(): void
	{
		$this->assertSame(array(ICMS_GROUP_USERS), SystemUsersHandler::resolveGroups(array(ICMS_GROUP_ADMIN), array(), null));
	}

	public function testWithoutGroupRightsAnExistingUserKeepsTheirGroups(): void
	{
		$this->assertNull(SystemUsersHandler::resolveGroups(array(ICMS_GROUP_ADMIN), array(2, 5), null));
	}

	public function testOnlyAssignableGroupsChangeAndOthersAreKept(): void
	{
		$assignable = array(2 => 'Registered', 4 => 'Editors');
		// posted: 4 and 1 (1 is not assignable); current: 2 and 6 (6 is not assignable)
		$this->assertSame(array(4, 6), SystemUsersHandler::resolveGroups(array('4', '1'), array(2, 6), $assignable));
	}

	public function testAnAdministratorCannotRemoveTheirOwnAdminGroup(): void
	{
		$assignable = array(1 => 'Webmasters', 2 => 'Registered');
		$this->assertSame(array(1, 2), SystemUsersHandler::resolveGroups(array(2), array(1, 2), $assignable, true));
		$this->assertSame(array(2), SystemUsersHandler::resolveGroups(array(2), array(1, 2), $assignable, false));
	}

	public function testAUserAlwaysHasAGroup(): void
	{
		$this->assertSame(array(ICMS_GROUP_USERS), SystemUsersHandler::resolveGroups(array(), array(), array(2 => 'Registered')));
	}

	public function testOnlyAWebmasterMayChangeAnotherWebmaster(): void
	{
		$webmaster = $this->target(5, true);
		$regular = $this->target(6, false);

		$this->assertFalse(SystemUsersHandler::mayEdit($webmaster, $this->actor(7, array(2, 4))));
		$this->assertTrue(SystemUsersHandler::mayEdit($webmaster, $this->actor(8, array(1, 2))));
		$this->assertTrue(SystemUsersHandler::mayEdit($webmaster, $this->actor(5, array(1))));
		$this->assertTrue(SystemUsersHandler::mayEdit($regular, $this->actor(7, array(2, 4))));
		$this->assertFalse(SystemUsersHandler::mayEdit($regular, null));
	}

	private function target(int $uid, bool $isWebmaster): SystemUsers
	{
		$user = $this->getMockBuilder(SystemUsers::class)
			->disableOriginalConstructor()
			->onlyMethods(array('isNew', 'isWebmaster', 'getVar'))
			->getMock();
		$user->method('isNew')->willReturn(false);
		$user->method('isWebmaster')->willReturn($isWebmaster);
		$user->method('getVar')->willReturn($uid);
		return $user;
	}

	private function actor(int $uid, array $groups): object
	{
		return new class($uid, $groups) {
			private $uid;
			private $groups;

			public function __construct(int $uid, array $groups)
			{
				$this->uid = $uid;
				$this->groups = $groups;
			}

			public function getVar($key)
			{
				return $this->uid;
			}

			public function getGroups()
			{
				return $this->groups;
			}
		};
	}

	public function testFilterDefaultsToActiveUsers(): void
	{
		$filter = new SystemUsersFilter();

		$this->assertFalse($filter->isActive());
		$this->assertSame("WHERE (level > '0')", $filter->getCriteria(1000000)->renderWhere());
	}

	public function testFilterDropsUnknownAndInvalidValues(): void
	{
		$filter = new SystemUsersFilter(array(
			'status' => 'everything',
			'mailok' => 'maybe',
			'posts_more' => '-3',
			'reg_less' => 'abc',
			'uname_match' => 9,
			'pass' => 'x',
			'groups' => array('3', 'x', '-1', '3'),
		));

		$this->assertSame('active', $filter->get('status'));
		$this->assertSame('both', $filter->get('mailok'));
		$this->assertSame('', $filter->get('posts_more'));
		$this->assertSame('', $filter->get('reg_less'));
		$this->assertSame(XOOPS_MATCH_START, $filter->get('uname_match'));
		$this->assertNull($filter->get('pass'));
		$this->assertSame(array(3), $filter->get('groups'));
	}

	public function testFilterCriteriaCombineWithAnd(): void
	{
		$now = 1000000;
		$filter = new SystemUsersFilter(array(
			'status' => 'inactive',
			'uname' => "o'b",
			'uname_match' => XOOPS_MATCH_CONTAIN,
			'email' => 'example.com',
			'email_match' => XOOPS_MATCH_END,
			'reg_more' => '2',
			'posts_less' => '10',
			'mailok' => 'mailok',
		));

		$this->assertTrue($filter->isActive());
		$this->assertSame(
			"WHERE (level = '0' AND uname LIKE '%o\\'b%' AND email LIKE '%example.com' AND user_regdate < '"
				. ($now - 2 * 86400) . "' AND posts < '10' AND user_mailok = '1')",
			$filter->getCriteria($now)->renderWhere()
		);
	}

	public function testFilterStatusAllAddsNoLevelCondition(): void
	{
		$filter = new SystemUsersFilter(array('status' => 'all', 'login_name' => 'adm', 'login_name_match' => XOOPS_MATCH_EQUAL));

		$this->assertSame("WHERE (login_name = 'adm')", $filter->getCriteria()->renderWhere());
	}
}
