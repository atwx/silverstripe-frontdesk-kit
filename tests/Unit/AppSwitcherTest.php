<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\View\AppSwitcherFilter;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskAppSwitcher;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;

class AppSwitcherTest extends SapphireTest
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::modify()->set(FrontdeskAppSwitcher::class, 'enabled', true);
        Config::modify()->set(FrontdeskAppSwitcher::class, 'current', 'friendlyteam');
        Config::modify()->set(FrontdeskAppSwitcher::class, 'filter', '');
    }

    public function testWithoutAFilterEveryAppIsListedAndTheCurrentOneIsMarked(): void
    {
        $apps = FrontdeskAppSwitcher::forTemplate()->Apps;
        $keys = $apps->column('Key');
        $this->assertContains('friendlyteam', $keys);
        $this->assertContains('friendlyplay', $keys);
        $this->assertTrue((bool) $apps->find('Key', 'friendlyteam')->IsCurrent);
        $this->assertSame('', $apps->find('Key', 'friendlyteam')->Href, 'the current one is no link');
        $this->assertNotSame('', $apps->find('Key', 'friendlyplay')->Href);
        $this->assertStringContainsString('friendlyteam.svg', $apps->find('Key', 'friendlyteam')->Logo);
    }

    public function testAFilterDecidesWhichAppsAreListedAndMayAddSome(): void
    {
        Config::modify()->set(FrontdeskAppSwitcher::class, 'filter', OnlyPlayAndOwn::class);

        $apps = FrontdeskAppSwitcher::forTemplate()->Apps;

        $this->assertSame(['friendlyteam', 'friendlyplay', 'own'], $apps->column('Key'));
        $this->assertSame('https://own.example.org', $apps->find('Key', 'own')->Href);
    }

    public function testTheLogosOfAllAppsAreOfferedForTheLoginPageOnlyWhenSwitchedOn(): void
    {
        Config::modify()->set(FrontdeskAppSwitcher::class, 'show_on_login', false);
        $this->assertNull(FrontdeskAppSwitcher::suiteLogos());

        Config::modify()->set(FrontdeskAppSwitcher::class, 'show_on_login', true);
        Config::modify()->set(FrontdeskAppSwitcher::class, 'filter', OnlyPlayAndOwn::class);
        $logos = FrontdeskAppSwitcher::suiteLogos();

        $this->assertContains('friendlyteam', $logos->column('Key'));
        $this->assertContains('friendlyboard', $logos->column('Key'), 'not narrowed by the filter');
        $this->assertStringContainsString('friendlyteam.svg', $logos->find('Key', 'friendlyteam')->Logo);
    }
}

class OnlyPlayAndOwn implements AppSwitcherFilter
{
    public function filter(array $apps, string $current): array
    {
        return [
            $current => $apps[$current],
            'friendlyplay' => $apps['friendlyplay'],
            'own' => ['title' => 'Own', 'url' => 'https://own.example.org'],
        ];
    }
}
