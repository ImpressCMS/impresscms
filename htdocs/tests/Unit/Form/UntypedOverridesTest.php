<?php

declare(strict_types=1);

namespace Icms\Tests\Unit\Form;

use PHPUnit\Framework\TestCase;

/**
 * Editors and modules written for 2.0 extend the form classes and override methods without
 * return types. A return type on the parent method makes PHP stop with a fatal error as soon
 * as such a class is loaded, so overridable form methods must not declare one.
 */
final class UntypedOverridesTest extends TestCase
{
    public function testOverridableFormMethodsHaveNoReturnType(): void
    {
        $typed = [];
        foreach (['Form', 'Ipf/Form'] as $directory) {
            $root = ICMS_LIBRARIES_PATH . '/Icms/' . $directory;
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $pattern = '/function\s+&?\s*(\w+)\s*\([^{;]*\)\s*:\s*\??[\w\\\\]+\s*[{;]/';
                preg_match_all($pattern, (string) file_get_contents($file->getPathname()), $matches);
                foreach ($matches[1] as $method) {
                    $typed[] = $directory . '/' . $file->getFilename() . '::' . $method;
                }
            }
        }

        self::assertSame([], $typed);
    }

    public function testLegacyEditorClassWithoutReturnTypesLoadsAndRenders(): void
    {
        // the class is declared through the legacy name, like the bundled editors do
        $element = new class ('caption', 'body', 'text') extends \icms_form_elements_Textarea {
            public function render()
            {
                return '<div>' . parent::render() . '</div>';
            }

            public function renderValidationJS()
            {
                return '';
            }
        };

        self::assertStringStartsWith('<div><textarea', $element->render());
    }
}
