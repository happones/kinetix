<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

use Closure;
use Happones\Kinetix\Data\FieldHelpData;
use Happones\Kinetix\Support\SafeMarkdown;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * An icon beside the label that opens the detail: what the setting does, what
 * changes with it. What nobody should miss belongs in `helperText()`, which is
 * always on screen.
 */
trait HasHelp
{
    /** @var array<string, string|Closure|null> */
    protected array $help = [];

    /** @var array<string, string|Closure|null> */
    protected array $helpStates = [];

    /**
     * Any text may be a Closure given the record; one that returns null leaves
     * that part out, and with nothing to say there is no icon.
     *
     * @param string|Closure|null $text  Markdown; HTML in it is dropped
     * @param string|Closure|null $url   a "Learn more" link, opened in a new tab
     * @param string|null         $icon  default: `kinetix.forms.help.icon`
     * @param string|null         $side  top | right | bottom | left
     * @param string|null         $width sm | md | lg
     */
    public function help(
        string|Closure|null $text,
        string|Closure|null $title = null,
        string|Closure|null $url = null,
        string|Closure|null $urlLabel = null,
        ?string $icon = null,
        ?string $side = null,
        ?string $width = null,
    ): static {
        self::assertHelpOption('side', $side, ['top', 'right', 'bottom', 'left']);
        self::assertHelpOption('width', $width, ['sm', 'md', 'lg']);

        $this->help = compact('text', 'title', 'url', 'urlLabel', 'icon', 'side', 'width');

        return $this;
    }

    protected function helpData(?Model $record = null): ?FieldHelpData
    {
        $read = static function (string|Closure|null $value) use ($record): ?string {
            $value = $value instanceof Closure ? $value($record) : $value;
            $value = $value === null ? '' : trim((string) $value);

            return $value === '' ? null : $value;
        };

        $text = $read($this->help['text'] ?? null);
        $url  = $read($this->help['url'] ?? null);
        $on   = $read($this->helpStates['on'] ?? null);
        $off  = $read($this->helpStates['off'] ?? null);

        // A closure may read it from the record: never a `javascript:` link.
        if ($url !== null && preg_match('~^(https?://|mailto:|tel:|[/?#])~i', $url) !== 1) {
            $url = null;
        }

        if ($text === null && $url === null && $on === null && $off === null) {
            return null;
        }

        $defaults = (array) config('kinetix.forms.help', []);

        return new FieldHelpData(
            title: $read($this->help['title'] ?? null),
            html: $text === null ? null : SafeMarkdown::toHtml($text),
            on: $on,
            off: $off,
            onLabel: $read($this->helpStates['onLabel'] ?? null),
            offLabel: $read($this->helpStates['offLabel'] ?? null),
            url: $url,
            urlLabel: $read($this->help['urlLabel'] ?? null),
            icon: $this->help['icon']   ?? $defaults['icon'] ?? null,
            side: $this->help['side']   ?? $defaults['side'] ?? 'top',
            width: $this->help['width'] ?? $defaults['width'] ?? 'md',
            hover: (bool) ($defaults['hover'] ?? true),
        );
    }

    /** @param array<int, string> $allowed */
    private static function assertHelpOption(string $option, ?string $value, array $allowed): void
    {
        if ($value !== null && ! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("help(): \${$option} is one of ".implode(', ', $allowed).", [{$value}] given.");
        }
    }
}
