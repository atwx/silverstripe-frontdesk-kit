<?php

namespace Atwx\SilverstripeFrontdeskKit\View;

use SilverStripe\Model\ArrayData;

/**
 * Fluent builder of Includes/FrontdeskStatusbar: a thin bar fixed to the
 * bottom of the viewport. Scaffolding only — nothing in the kit renders
 * content into it yet; see docs/statusbar.md.
 */
final class FrontdeskStatusbar
{
    private string $content = '';

    public static function create(): self
    {
        return new self();
    }

    /**
     * Raw HTML content of the bar.
     */
    public function content(string $html): self
    {
        $this->content = $html;
        return $this;
    }

    public function data(): ArrayData
    {
        return ArrayData::create([
            'Content' => $this->content,
        ]);
    }
}
