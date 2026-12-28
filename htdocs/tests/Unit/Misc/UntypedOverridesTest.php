<?php

declare(strict_types=1);

namespace Icms\Tests\Unit\Misc;

use PHPUnit\Framework\TestCase;

/**
 * Editors and modules written for 2.0 extend the library classes and override methods without
 * return types. A return type on the parent method makes PHP stop with a fatal error as soon
 * as such a class is loaded, so overridable methods that exist in 2.0 must not declare one.
 */
final class UntypedOverridesTest extends TestCase
{
    /** Methods that already had a return type in 2.0, or that are new in 2.1 */
    private const ALLOWED = [
        'Core/Filesystem.php' => ['getFileCount', 'moveVendorToTrust', 'finalizeTrustVendor'],
        'Core/MarkdownFilter.php' => ['filterMarkdown', 'getConverter'],
        'Core/Versioncheckergithub.php' => [
            'check', 'getLatestVersionNumber', 'getInstalledVersionNumber', 'getLatestVersionName',
            'getInstalledVersionName', 'hasUpdate', 'hasLatest',
        ],
        // new in 2.1: nothing in 2.0 can override these
        'File/Mimetype/ContextSynchronizer.php' => [
            'install', 'parseDeclaration', 'uninstall', 'update',
        ],
        'File/Mimetype/DatabaseRepository.php' => [
            'getContexts', 'getModuleId', 'getPermittedIds', 'getRegistry',
        ],
        'File/Mimetype/RepositoryInterface.php' => [
            'getContexts', 'getModuleId', 'getPermittedIds', 'getRegistry',
        ],
        'File/Mimetype/Service.php' => [
            'acceptsType', 'canonicalType', 'clearCache', 'currentGroups', 'detectContentType',
            'extensionOf', 'getAcceptAttribute', 'getAllowed', 'getContexts', 'getEntryForExtension',
            'getEntryForFilename', 'getInstance', 'getModuleId', 'getRegistry', 'isAllowed',
            'isContentDetectionAvailable', 'isEntryPermitted', 'isValidContextName', 'matchesCodeList',
            'notice', 'permissionName', 'resolveContext', 'setContentDetectionAvailable', 'setInstance',
            'splitTypes', 'translateTitle',
        ],
        'Core/VersioncheckerInterface.php' => ['getInstalledVersionNumber', 'getLatestVersionNumber'],
        'Core/Versionchecker_RSS.php' => ['hasUpdate'],
    ];

    /**
     * Typed in 2.0 as well, except for Ipf/Handler.php: modules written for PHP 8 redeclare those
     * three with a type, and PHP accepts only one of the two forms.
     */
    private const ALLOWED_PROPERTIES = [
        'Form/Element.php' => ['customTemplate', 'tpl'],
        'Ipf/Handler.php' => ['identifierName', '_moduleName', '_uploadPath'],
        'View/Tpl.php' => ['currentTheme'],
    ];

    public function testInheritablePropertiesHaveNoType(): void
    {
        $root = ICMS_LIBRARIES_PATH . '/Icms';
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        $typed = [];
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $path = strtr(substr($file->getPathname(), strlen($root) + 1), '\\', '/');
            $pattern = '/^\s*(?:(?:public|protected|static)\s+)+(?!(?:static|public|protected|private|var)\b)\??[\w\\\\|]+\s+\$(\w+)/m';
            preg_match_all($pattern, (string) file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $property) {
                if (!in_array($property, self::ALLOWED_PROPERTIES[$path] ?? [], true)) {
                    $typed[] = $path . '::$' . $property;
                }
            }
        }

        self::assertSame([], $typed);
    }

    public function testOverridableMethodsHaveNoReturnType(): void
    {
        $root = ICMS_LIBRARIES_PATH . '/Icms';
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        $scanned = 0;
        $typed = [];
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $scanned++;
            $path = strtr(substr($file->getPathname(), strlen($root) + 1), '\\', '/');
            $source = (string) file_get_contents($file->getPathname());
            // nothing can extend a final class, so its methods cannot be overridden
            if (preg_match('/^\s*final\s+class\b/m', $source)) {
                continue;
            }
            foreach ($this->typedMethods($source) as $method) {
                if (!in_array($method, self::ALLOWED[$path] ?? [], true)) {
                    $typed[] = $path . '::' . $method;
                }
            }
        }

        self::assertGreaterThan(100, $scanned);
        self::assertSame([], $typed);
    }

    /**
     * @return array<int, string> names of the non-private methods that declare a return type
     */
    private function typedMethods(string $source): array
    {
        $tokens = array_values(array_filter(token_get_all($source), static function ($token) {
            return !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true);
        }));
        $text = static function ($token): string {
            return is_array($token) ? $token[1] : $token;
        };

        $found = [];
        $private = false;
        foreach ($tokens as $i => $token) {
            if (is_array($token) && $token[0] === T_PRIVATE) {
                $private = true;
                continue;
            }
            if (is_array($token) && in_array($token[0], [T_STATIC, T_FINAL, T_ABSTRACT], true)) {
                continue;
            }
            if (is_array($token) && $token[0] === T_FUNCTION && !$private) {
                $j = $i + 1;
                if ($text($tokens[$j]) === '&') {
                    $j++;
                }
                $name = $text($tokens[$j]);
                if ($name !== '(') {
                    $depth = 0;
                    do {
                        $j++;
                        $depth += $text($tokens[$j]) === '(' ? 1 : ($text($tokens[$j]) === ')' ? -1 : 0);
                    } while ($depth > 0);
                    if ($text($tokens[$j + 1]) === ':') {
                        $found[] = $name;
                    }
                }
            }
            $private = false;
        }

        return $found;
    }

    public function testLegacyFormElementLoadsAndRenders(): void
    {
        // extends the legacy name and redeclares properties untyped, like 2.0 code does
        $element = new class ('caption', 'body', 'text') extends \icms_form_elements_Textarea {
            public $customValidationCode = [];
            protected $_name;
            protected $_caption;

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
        self::assertSame('caption', $element->getCaption());
    }

    public function testLegacyCriteriaElementLoadsAndRenders(): void
    {
        $criteria = new class extends \icms_db_criteria_Element {
            public $order = 'DESC';
            public $limit = 5;

            public function render()
            {
                return 'a = 1';
            }

            public function getSort()
            {
                return 'a';
            }
        };

        self::assertSame('a = 1', $criteria->render());
        self::assertSame('a', $criteria->getSort());
        self::assertSame('DESC', $criteria->getOrder());
        self::assertSame(5, $criteria->getLimit());
    }

    public function testLegacyEntityLoads(): void
    {
        $entity = new class extends \icms_core_Object {
            public $vars = [];
            public $cleanVars = [];
            protected $_errors = [];

            public function isNew()
            {
                return true;
            }
        };

        self::assertTrue($entity->isNew());
        self::assertSame([], $entity->getErrors());
    }
}
