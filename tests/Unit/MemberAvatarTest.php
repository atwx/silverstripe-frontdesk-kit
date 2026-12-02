<?php

namespace Atwx\SilverstripeFrontdeskKitTests\Unit;

use Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Security\Member;

/**
 * The avatar's picture: Gravatar by default, nothing from outside with gravatar: false.
 */
class MemberAvatarTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected static $required_extensions = [
        Member::class => [MemberAvatarExtension::class],
    ];

    public function testGravatarCanBeSwitchedOff(): void
    {
        $member = Member::create(['FirstName' => 'Ada', 'Surname' => 'Lovelace', 'Email' => 'ada@example.org']);
        $member->write();
        Config::modify()->set(MemberAvatarExtension::class, 'gravatar', true);
        $this->assertStringStartsWith('https://www.gravatar.com/avatar/', (string) $member->AvatarImageURL());

        Config::modify()->set(MemberAvatarExtension::class, 'gravatar', false);
        $this->assertNull($member->AvatarImageURL(), 'the initials instead');
        $this->assertSame('AL', $member->AvatarInitials());
    }
}
