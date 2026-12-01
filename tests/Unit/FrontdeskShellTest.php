<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\Controller\FrontdeskController;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskShell;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Model\ArrayData;
use SilverStripe\Security\Member;
use SilverStripe\Security\Security;
use SilverStripe\View\SSViewer;

class FrontdeskShellTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        Config::modify()->set(FrontdeskShell::class, 'enabled', true);
        Config::modify()->set(FrontdeskShell::class, 'app_name', 'testapp');
        Config::modify()->set(FrontdeskShell::class, 'tenant_switch', false);
        Config::modify()->set(FrontdeskShell::class, 'guests', false);
        Config::modify()->set(FrontdeskShell::class, 'scroll_main', false);
        // The kit's shell on its own, without the app's extensions (updateShell).
        Config::modify()->set(FrontdeskShell::class, 'extensions', []);
        Config::modify()->set(FrontdeskController::class, 'main_navigation', [
            'start' => ['title' => 'Start', 'link' => '/', 'icon' => 'house'],
            'secret' => ['title' => 'Secret', 'link' => 'secret', 'permission' => 'ADMIN'],
        ]);
        Config::modify()->set(FrontdeskController::class, 'secondary_navigation', []);
        Security::setCurrentUser(null);
    }

    private function sidebar(ArrayData $shell): string
    {
        return (string) $shell->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar']));
    }

    public function testNoShellForVisitorsByDefault(): void
    {
        $this->assertNull(FrontdeskShell::current());
    }

    public function testVisitorsGetTheShellWithLogInWhenSwitchedOn(): void
    {
        Config::modify()->set(FrontdeskShell::class, 'guests', true);
        $shell = FrontdeskShell::create()->build(null);

        $this->assertInstanceOf(ArrayData::class, $shell);
        $this->assertNull($shell->CurrentMember);
        $this->assertStringContainsString('BackURL=', (string) $shell->LoginLink);

        $html = $this->sidebar($shell);
        $this->assertStringContainsString('>Start<', $html);
        $this->assertStringNotContainsString('Secret', $html, 'permission still applies');
        $this->assertStringContainsString('btn btn-primary', $html, 'log in instead of the member menu');
        $this->assertStringNotContainsString('fdk-member-menu', $html);
    }

    public function testMembersKeepTheirMenu(): void
    {
        Config::modify()->set(FrontdeskShell::class, 'guests', true);
        $member = Member::create(['FirstName' => 'Ada', 'Email' => 'ada@example.org']);
        $member->write();
        $shell = FrontdeskShell::create()->build($member);

        $this->assertSame('', $shell->LoginLink);
        $html = $this->sidebar($shell);
        $this->assertStringContainsString('fdk-member-menu', $html);
        $this->assertStringContainsString('Ada', $html);
    }

    public function testOnlyThePageScrollsWhenSwitchedOn(): void
    {
        $member = Member::create(['FirstName' => 'Ada', 'Email' => 'ada@example.org']);
        $member->write();
        $this->assertFalse(FrontdeskShell::create()->build($member)->ScrollMain);

        Config::modify()->set(FrontdeskShell::class, 'scroll_main', true);
        $this->assertTrue(FrontdeskShell::create()->build($member)->ScrollMain);
    }
}
