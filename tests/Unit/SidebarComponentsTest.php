<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\View\FrontdeskCsp;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskSidebarSwitcher;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskSidebarTree;
use Atwx\SilverstripeFrontdeskKit\View\FrontdeskThemeScript;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\View\SSViewer;

/**
 * Tree, switcher menu links, bell, search parameters and the theme script's CSP hash.
 */
class SidebarComponentsTest extends SapphireTest
{
    private function render(string $template, $data): string
    {
        return (string) ArrayData::create(['Data' => $data])->customise(is_array($data) ? $data : [])
            ->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\\' . $template]));
    }

    private function tree(): FrontdeskSidebarTree
    {
        return FrontdeskSidebarTree::create([
            ['id' => 1, 'title' => 'Chapter', 'link' => 's/doc/chapter', 'version' => 3, 'children' => [
                ['id' => 2, 'title' => 'Page <b>', 'link' => 's/doc/page', 'current' => true],
            ]],
            ArrayData::create(['ID' => 4, 'Title' => 'Other', 'Link' => 's/doc/other', 'Children' => ArrayList::create()]),
        ]);
    }

    private function sidebar(array $section): string
    {
        return (string) ArrayData::create(['Sections' => ArrayList::create([ArrayData::create($section)])])
            ->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar']));
    }

    public function testTheTreeIsANestedListOpenToTheCurrentNode(): void
    {
        $html = $this->sidebar(['Title' => 'Pages', 'Tree' => $this->tree()->withAddLink('s/doc/new', 'New page', 'data-app-modal')]);

        $this->assertStringContainsString('<details open>', $html, 'open down to the current page');
        $this->assertStringContainsString('<a href="s/doc/page" class="menu-active" aria-current="page">Page &lt;b&gt;</a>', $html);
        $this->assertStringContainsString('<a href="s/doc/other">Other</a>', $html);
        $this->assertMatchesRegularExpression('#<a href="s/doc/new" class="fdk-tree-add[^"]*" data-app-modal>#', $html);
        $this->assertStringNotContainsString('data-fdk-tree-config', $html, 'no Wunderbaum unless asked for');
        $this->assertStringContainsString('<div class="fdk-sidebar-tree">', $html);
        $this->assertStringNotContainsString('frontdesk-tree.js', $html);
    }

    public function testAnEditableTreeLoadsWunderbaumWithItsConfig(): void
    {
        $tree = $this->tree()->editable(true, 'token')->withRootID(9)
            ->withAction('open', 'Open')
            ->withAction('post', 'Archive', 'archive', ['editable' => true, 'danger' => true, 'remove' => true]);
        $html = $this->sidebar(['Tree' => $tree]);

        $this->assertStringContainsString('<div class="fdk-sidebar-tree" data-fdk-tree>', $html);
        $this->assertStringContainsString('frontdesk-tree.js', $html);
        $this->assertSame(1, preg_match('#<script type="application/json" data-fdk-tree-config>(.*?)</script>#s', $html, $m));
        $config = json_decode($m[1], true);
        $this->assertTrue($config['editable']);
        $this->assertSame('9', $config['rootId']);
        $this->assertSame('token', $config['securityId']);
        $this->assertSame('1', $config['source'][0]['key']);
        $this->assertSame(3, $config['source'][0]['version']);
        $this->assertTrue($config['source'][0]['expanded']);
        $this->assertTrue($config['source'][0]['children'][0]['current']);
        $this->assertSame(['open', 'post'], array_column($config['actions'], 'type'));
        $this->assertTrue($config['actions'][1]['remove']);
        $this->assertFalse($config['actions'][1]['icon']);
        $this->assertStringNotContainsString('<b>', $m[1], 'no markup breaks out of the JSON');

        $readOnly = $this->tree()->withWunderbaum()
            ->withAction('open', 'Open')
            ->withAction('post', 'Archive', 'archive', ['editable' => true]);
        $config = json_decode($readOnly->ConfigJSON(), true);
        $this->assertFalse($config['editable']);
        $this->assertSame(['open'], array_column($config['actions'], 'type'), 'no editing actions in a read-only tree');
    }

    public function testNodesMayCarryAnIcon(): void
    {
        $rows = [
            ['id' => 1, 'title' => 'Sponsors', 'link' => 's/doc/sponsors', 'icon' => 'database'],
            ['id' => 2, 'title' => 'Page', 'link' => 's/doc/page', 'icon' => 'x" onclick="y'],
            ['id' => 3, 'title' => 'Plain', 'link' => 's/doc/plain'],
        ];
        $config = json_decode(FrontdeskSidebarTree::create($rows)->withWunderbaum()->ConfigJSON(), true);
        $this->assertSame('fdk-tree-icon fdk-tree-icon-database', $config['source'][0]['icon']);
        $this->assertSame('fdk-tree-icon fdk-tree-icon-xonclicky', $config['source'][1]['icon'], 'only a class name gets through');
        $this->assertArrayNotHasKey('icon', $config['source'][2], 'no icon unless asked for');

        $html = $this->sidebar(['Tree' => FrontdeskSidebarTree::create($rows)]);
        $this->assertStringContainsString('<a href="s/doc/sponsors"><i class="fdk-tree-icon fdk-tree-icon-database" aria-hidden="true"></i>Sponsors</a>', $html);
        $this->assertStringContainsString('<a href="s/doc/plain">Plain</a>', $html);
    }

    public function testSwitcherMenuLinksSitAboveTheOptions(): void
    {
        $switcher = FrontdeskSidebarSwitcher::create()->withIcon('book-open')
            ->withMenuTitle('Handbook')
            ->withMenuLink('manage/space/doc', 'Settings', 'settings')
            ->option('Handbook', 's/doc', true)
            ->option('Concept', 's/concept');
        $html = (string) $switcher->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebarSwitcher']));

        $settings = strpos($html, 'href="manage/space/doc"');
        $this->assertNotFalse($settings);
        $this->assertLessThan(strpos($html, 'href="s/concept"'), $settings);
        $this->assertStringContainsString('<li class="menu-title min-w-0 whitespace-normal break-words">Handbook</li>', $html);
        $this->assertStringContainsString('data-lucide="settings"', $html);
    }

    public function testTheBellNextToTheSearchFieldWithItsParameters(): void
    {
        $html = (string) ArrayData::create([
            'Search' => ArrayData::create([
                'Action' => 'search',
                'Placeholder' => 'Search …',
                'Hidden' => ArrayList::create([ArrayData::create(['Name' => 'space', 'Value' => 'doc'])]),
            ]),
            'Notifications' => ArrayData::create(['Link' => 'notifications', 'Count' => 4, 'Active' => false]),
            'Sections' => ArrayList::create(),
        ])->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskSidebar']));

        $this->assertStringContainsString('<input type="hidden" name="space" value="doc">', $html);
        $this->assertStringContainsString('fdk-notification-bell', $html);
        $this->assertMatchesRegularExpression('#badge[^>]*>4</span>#', $html);
        $this->assertSame(1, substr_count($html, 'fdk-notification-bell'), 'not in the head as well');
    }

    public function testViewTransitionsWaitForTheEndOfTheSidebar(): void
    {
        $head = (string) ArrayData::create([])
            ->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskViewTransitions']));
        $this->assertStringContainsString('frontdesk-transitions.css', $head);
        $this->assertStringContainsString('frontdesk-transitions.js', $head);
        $this->assertStringContainsString('<link rel="expect" href="#fdk-sidebar-end" blocking="render">', $head);
        $this->assertStringNotContainsString('<script>', $head, 'no inline code');

        $sidebar = $this->sidebar(['Items' => ArrayList::create()]);
        $this->assertStringContainsString('data-fdk-sidebar-scroll', $sidebar);
        $this->assertMatchesRegularExpression('#<span id="fdk-sidebar-end" hidden></span>\s*</nav>#', $sidebar);
    }

    public function testTheThemeScriptMatchesItsCspHash(): void
    {
        $html = (string) ArrayData::create(['LegacyKey' => 'fb-theme'])
            ->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskThemeScript']));
        $this->assertSame(1, preg_match('#<script>(.*?)</script>#s', $html, $m));
        $this->assertSame(FrontdeskThemeScript::code('fb-theme'), $m[1]);
        $this->assertStringContainsString("localStorage.removeItem('fb-theme')", $m[1]);

        Config::modify()->set(FrontdeskCsp::class, 'theme_legacy_keys', ['fb-theme']);
        $this->assertSame(
            ["'sha256-" . base64_encode(hash('sha256', $m[1], true)) . "'"],
            FrontdeskCsp::scriptHashes()
        );
    }

    public function testSidebarAndMobileBarEntriesCarryTheirHotkey(): void
    {
        $items = \Atwx\SilverstripeFrontdeskKit\Navigation\FrontdeskSidebarEntries::entries([
            ['icon' => 'inbox', 'title' => 'Inbox', 'link' => 'inbox', 'hotkey' => 'g i'],
            ['icon' => 'sun', 'title' => 'Today', 'link' => 'today'],
        ], 'inbox');
        $this->assertSame('g i', $items->first()->Hotkey);

        $html = $this->sidebar(['Items' => $items]);
        $this->assertStringContainsString('<a href="inbox" data-fdk-hotkey="g i"', $html);
        $this->assertSame(1, substr_count($html, 'data-fdk-hotkey='));

        $tab = (string) $items->first()->renderWith(SSViewer::create(['Atwx\SilverstripeFrontdeskKit\Includes\FrontdeskMobileBarTab']));
        $this->assertStringContainsString('data-fdk-hotkey="g i"', $tab);
    }
}
