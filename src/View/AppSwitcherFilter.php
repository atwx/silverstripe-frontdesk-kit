<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

/**
 * Decides which apps the app switcher lists for the person (FrontdeskAppSwitcher, config `filter`):
 * e.g. only those they may use, as the one that knows the access (the sign-in) says.
 */
interface AppSwitcherFilter
{
    /**
     * @param array<string, array<string, string>> $apps key => [title, description, logo, url]
     * @param string $current key of the app that is showing the switcher
     * @return array<string, array<string, string>> the apps to list, in this order
     */
    public function filter(array $apps, string $current): array;
}
