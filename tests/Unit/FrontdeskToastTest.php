<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\View\FrontdeskToast;
use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Control\Session;
use SilverStripe\Dev\SapphireTest;

class FrontdeskToastTest extends SapphireTest
{
    private HTTPRequest $request;

    private Controller $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new HTTPRequest('POST', '/things/save');
        $this->request->setSession(new Session([]));
        $this->controller = Controller::create();
        $this->controller->setRequest($this->request);
        $this->controller->pushCurrent();
    }

    protected function tearDown(): void
    {
        $this->controller->popCurrent();
        parent::tearDown();
    }

    public function testAnHtmxAnswerCarriesTheToastsNextToItsOwnTriggers(): void
    {
        FrontdeskToast::add('Gespeichert.');
        $undo = FrontdeskToast::undo('/things/restore', ['ID' => 5]);
        FrontdeskToast::add('Verworfen.', $undo);
        $this->request->addHeader('HX-Request', 'true');
        $response = HTTPResponse::create()->addHeader('HX-Trigger', 'listChanged, countChanged');

        FrontdeskToast::deliver($this->request, $response);

        $events = json_decode($response->getHeader('HX-Trigger'), true);
        $this->assertSame(['listChanged', 'countChanged', 'fdk-toast'], array_keys($events));
        $this->assertSame(['post' => '/things/restore', 'values' => ['ID' => 5]], array_slice($undo, 1));
        $this->assertSame([
            ['text' => 'Gespeichert.'],
            ['text' => 'Verworfen.', 'action' => $undo],
        ], $events['fdk-toast']['toasts']);
        $this->assertSame('[]', FrontdeskToast::pending(), 'delivered once only');
    }

    public function testAJsonTriggerIsKept(): void
    {
        FrontdeskToast::add('Gespeichert.');
        $this->request->addHeader('HX-Request', 'true');
        $response = HTTPResponse::create()->addHeader('HX-Trigger', '{"closeModal":{"id":"x"}}');

        FrontdeskToast::deliver($this->request, $response);

        $events = json_decode($response->getHeader('HX-Trigger'), true);
        $this->assertSame(['id' => 'x'], $events['closeModal']);
        $this->assertCount(1, $events['fdk-toast']['toasts']);
    }

    public function testRedirectsAndFullPagesLeaveThemForThePage(): void
    {
        FrontdeskToast::add('Angelegt.', FrontdeskToast::open('Ansehen', '/things/1', '/things/1/panel'));

        $this->request->addHeader('HX-Request', 'true');
        $redirect = HTTPResponse::create()->redirect('/things');
        FrontdeskToast::deliver($this->request, $redirect);
        $this->assertNull($redirect->getHeader('HX-Trigger'));

        $this->request->removeHeader('HX-Request');
        $page = HTTPResponse::create('<html></html>');
        FrontdeskToast::deliver($this->request, $page);
        $this->assertNull($page->getHeader('HX-Trigger'));

        $this->assertSame(
            [['text' => 'Angelegt.', 'action' => ['label' => 'Ansehen', 'url' => '/things/1', 'panel' => '/things/1/panel']]],
            json_decode(FrontdeskToast::pending(), true)
        );
        $this->assertSame('[]', FrontdeskToast::pending());
    }

    public function testErrorsAreMarkedAndOnlyTheLastTenWait(): void
    {
        FrontdeskToast::add('Hat nicht geklappt.', null, 'error');
        FrontdeskToast::add('Nur zur Info.', null, 'info');
        FrontdeskToast::add('Unbekannt.', null, 'whatever');
        $this->assertSame(
            [['text' => 'Hat nicht geklappt.', 'type' => 'error'], ['text' => 'Nur zur Info.', 'type' => 'info'], ['text' => 'Unbekannt.']],
            json_decode(FrontdeskToast::pending(), true)
        );

        for ($i = 1; $i <= 12; $i++) {
            FrontdeskToast::add('Nr. ' . $i);
        }
        $texts = array_column(json_decode(FrontdeskToast::pending(), true), 'text');
        $this->assertSame(['Nr. 3', 'Nr. 12'], [$texts[0], $texts[9]]);
        $this->assertCount(10, $texts);
    }
}
