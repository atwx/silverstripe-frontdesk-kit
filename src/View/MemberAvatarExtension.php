<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Assets\Image;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\Security\Member;

/**
 * Includes/FrontdeskAvatar for a Member: initials/hue placeholder, falling
 * back from an uploaded image to Gravatar to plain initials. Opt-in — add it
 * to a project's own config, it is not registered by the kit itself:
 *
 *   SilverStripe\Security\Member:
 *     extensions:
 *       - Atwx\SilverstripeFrontdeskKit\View\MemberAvatarExtension
 *
 * @extends Extension<Member>
 */
class MemberAvatarExtension extends Extension
{
    /**
     * @var array<string, string>
     */
    private static array $db = [
        // Address the Gravatar is registered for, when not the login email.
        'GravatarEmail' => 'Varchar(254)',
    ];

    /**
     * @var array<string, string>
     */
    private static array $has_one = [
        'Avatar' => Image::class,
    ];

    /**
     * The picture is published with the member.
     *
     * @var string[]
     */
    private static array $owns = [
        'Avatar',
    ];

    /**
     * Pixel size of the uploaded image's thumbnail and of the Gravatar
     * request; the template's Size ('xs'/'sm'/'md'/'lg') only picks a CSS
     * class and is independent of this.
     */
    private static int $avatar_size = 96;

    /**
     * Gravatar as the second step (an external request from the browser); apps
     * without external resources (GDPR, a strict CSP) switch it off and get the
     * uploaded image or the initials.
     */
    private static bool $gravatar = true;

    /**
     * Uppercase first letter of FirstName + first letter of Surname, or the
     * first letter of the email address if there is no FirstName.
     */
    public function AvatarInitials(): string
    {
        $member = $this->getOwner();
        $first = (string) $member->FirstName;
        $last = (string) $member->Surname;
        if ($first !== '') {
            return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
        }
        $email = (string) $member->Email;
        return $email !== '' ? mb_strtoupper(mb_substr($email, 0, 1)) : '';
    }

    /**
     * A stable hue (0-359) from the member's ID, for the initials placeholder.
     */
    public function AvatarHue(): int
    {
        return ((int) $this->getOwner()->ID * 137) % 360;
    }

    /**
     * Display name for the title/aria-label of the avatar.
     */
    public function AvatarName(): string
    {
        $member = $this->getOwner();
        $name = trim((string) $member->FirstName . ' ' . (string) $member->Surname);
        return $name !== '' ? $name : (string) $member->Email;
    }

    /**
     * The uploaded Avatar image (thumbnailed), else a Gravatar image, else
     * null (the template then shows the initials placeholder). Gravatar is
     * only attempted with a validated email address — an empty or malformed
     * one (e.g. a bare username, no @) returns null immediately rather than
     * building a broken Gravatar URL.
     */
    public function AvatarImageURL(): ?string
    {
        $member = $this->getOwner();
        $size = (int) Config::inst()->get(self::class, 'avatar_size');
        $avatar = $member->Avatar();
        if ($avatar && $avatar->exists()) {
            return $avatar->Fill($size, $size)->getURL();
        }
        if (!Config::inst()->get(self::class, 'gravatar')) {
            return null;
        }
        $email = $this->gravatarEmail($member);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $hash = hash('sha256', mb_strtolower(trim($email)));
        return "https://www.gravatar.com/avatar/{$hash}?s={$size}&d=404";
    }

    /**
     * GravatarEmail falling back to Email.
     */
    private function gravatarEmail(Member $member): string
    {
        // Typed by people: spaces around it do not make it another address.
        $email = $member->hasField('GravatarEmail') ? trim((string) $member->GravatarEmail) : '';
        return $email !== '' ? $email : trim((string) $member->Email);
    }
}
