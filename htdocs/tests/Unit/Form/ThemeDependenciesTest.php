<?php
/**
 * Verifies that Icms\Form\Theme renders the data attributes and script that
 * assets/js/form-dependencies.js uses to show or hide dependent rows.
 *
 * @package icms\tests
 */

declare(strict_types=1);

namespace Form;

use Icms\Form\Element;
use Icms\Form\Theme;
use PHPUnit\Framework\TestCase;

final class ThemeDependenciesTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        if (!defined('_CHARSET')) {
            define('_CHARSET', 'UTF-8');
        }
        if (!defined('_GLOBAL_LEFT')) {
            define('_GLOBAL_LEFT', 'left');
        }
    }

    private function element(string $name): Element
    {
        $element = new class extends Element {
            public function __construct()
            {
            }

            public function render(): string
            {
                return '<input name="' . $this->getName() . '" />';
            }
        };
        $element->setName($name);
        $element->setCaption($name);
        return $element;
    }

    public function testSetDependenciesNormalisesConditions(): void
    {
        $element = $this->element('smtpauthport');
        $element->setDependencies([
            ['field' => 'mailmethod', 'values' => ['smtpauth']],
            ['field' => 'ldap_provisionning', 'values' => [1]],
            ['values' => ['missing field']],
            'not a condition',
        ]);

        self::assertSame(
            [
                ['field' => 'mailmethod', 'values' => ['smtpauth']],
                ['field' => 'ldap_provisionning', 'values' => ['1']],
            ],
            $element->getDependencies()
        );
    }

    public function testRowsCarryFieldNameAndDependencies(): void
    {
        $controller = $this->element('mailmethod');
        $dependent = $this->element('smtphost');
        $dependent->setDependencies([['field' => 'mailmethod', 'values' => ['smtp', 'smtpauth']]]);

        $form = new Theme('Mail', 'pref_form', 'admin.php');
        $form->addElement($controller);
        $form->addElement($dependent);
        $html = $form->render();

        self::assertStringContainsString("data-icms-field='mailmethod'><td", $html);
        $expected = htmlspecialchars(
            json_encode([['field' => 'mailmethod', 'values' => ['smtp', 'smtpauth']]]),
            ENT_QUOTES
        );
        self::assertStringContainsString("data-icms-field='smtphost' data-icms-depends='" . $expected . "'", $html);
        self::assertSame(1, substr_count($html, 'data-icms-depends='));
        self::assertSame(1, substr_count($html, '/assets/js/form-dependencies.js'));
    }

    public function testNoScriptWithoutDependencies(): void
    {
        $form = new Theme('Mail', 'pref_form', 'admin.php');
        $form->addElement($this->element('mailmethod'));
        $html = $form->render();

        self::assertStringNotContainsString('data-icms-depends', $html);
        self::assertStringNotContainsString('form-dependencies.js', $html);
    }
}
