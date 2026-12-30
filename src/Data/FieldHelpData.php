<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The detail behind a field's help icon.
 */
#[TypeScript]
class FieldHelpData extends Data
{
    public function __construct(
        public ?string $title = null,
        /** Safe HTML, rendered from the developer's Markdown. */
        public ?string $html = null,
        /** What happens while a toggle or checkbox is on, and while it's off. */
        public ?string $on = null,
        public ?string $off = null,
        /** In place of the shipped "When on" / "When off". */
        public ?string $onLabel = null,
        public ?string $offLabel = null,
        public ?string $url = null,
        public ?string $urlLabel = null,
        public ?string $icon = null,
        /** top | right | bottom | left */
        public string $side = 'top',
        /** sm | md | lg */
        public string $width = 'md',
        /** Whether the mouse over the icon opens it too, besides the click. */
        public bool $hover = true,
    ) {}
}
