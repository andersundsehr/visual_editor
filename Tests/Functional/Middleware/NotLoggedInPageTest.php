<?php

declare(strict_types=1);

namespace TYPO3\CMS\VisualEditor\Tests\Functional\Middleware;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function preg_match;

final class NotLoggedInPageTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/visual_editor',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/not_logged_in.csv');
        $this->get(SiteWriter::class)->write('test', [
            'rootPageId' => 1,
            'base' => 'https://example.com/',
            'languages' => [
                [
                    'languageId' => 0,
                    'title' => 'English',
                    'locale' => 'en_US.UTF-8',
                    'base' => '/',
                ],
            ],
        ]);
        $this->setUpFrontendRootPage(1, ['EXT:visual_editor/Tests/Functional/Middleware/Fixtures/not_logged_in.typoscript']);
    }

    #[Test]
    public function pageWithoutBackendLoginAllowsOnlyItsOwnStyleSheet(): void
    {
        $response = $this->executeFrontendSubRequest(
            (new InternalRequest('https://example.com/'))->withQueryParameters(['editMode' => 1]),
        );
        $content = (string)$response->getBody();

        self::assertSame(401, $response->getStatusCode());
        $contentSecurityPolicy = $response->getHeaderLine('Content-Security-Policy');
        $pattern = "#^default-src 'none'; style-src 'nonce-([A-Za-z0-9_-]+)'; base-uri 'none'; form-action 'none'$#";
        if (preg_match($pattern, $contentSecurityPolicy, $matches) !== 1) {
            self::fail('Unexpected Content-Security-Policy: ' . $contentSecurityPolicy);
        }

        self::assertStringContainsString('<style nonce="' . $matches[1] . '">', $content);
        self::assertStringNotContainsString('<script', $content);
        self::assertStringNotContainsString(' style="', $content);
        self::assertStringNotContainsString(' onclick="', $content);
        self::assertStringContainsString('<span class="domain">example.com</span>', $content);
        self::assertStringContainsString('href="https://example.com/?editMode=1"', $content);
    }
}
