<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components\Concerns;

use Closure;
use Happones\Kinetix\Data\FormFieldData;
use Happones\Kinetix\Support\Contracts\HasIcon;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Options shown as cards, each with an icon and a line of description, for a
 * choice that deserves more room than a dot and a word. The value, the
 * validation and the options stay the field's own: only the look changes.
 */
trait HasOptionCards
{
    protected ?int $cardColumns = null;

    /** @var array<array-key, string>|Closure */
    protected array|Closure $optionDescriptions = [];

    /** @var array<array-key, string>|Closure */
    protected array|Closure $optionIcons = [];

    /**
     * Show the options as cards, up to `$columns` side by side: fewer when
     * the room runs out, as on a phone. Search and "Select all" don't apply.
     */
    public function cards(int $columns = 2): static
    {
        if ($columns < 1 || $columns > 6) {
            throw new InvalidArgumentException(sprintf('The cards of the "%s" field take 1 to 6 columns; got %d.', (string) $this->name, $columns));
        }

        $this->cardColumns = $columns;

        return $this;
    }

    /**
     * The line under each card's label: option value => text. A closure
     * receives the record.
     *
     * @param array<array-key, string>|Closure $descriptions
     */
    public function optionDescriptions(array|Closure $descriptions): static
    {
        $this->optionDescriptions = $descriptions;

        return $this;
    }

    /**
     * Each card's icon: option value => icon name. A closure receives the
     * record. Options from an enum that implements {@see HasIcon} bring theirs.
     *
     * @param array<array-key, string>|Closure $icons
     */
    public function optionIcons(array|Closure $icons): static
    {
        $this->optionIcons = $icons;

        return $this;
    }

    protected function applyOptionCards(FormFieldData $data, ?Model $record): void
    {
        if ($this->cardColumns === null) {
            return;
        }

        $data->type       = 'choice-cards';
        $data->isMultiple = $this->holdsSeveralOptions();
        $data->columns    = $this->cardColumns;

        $descriptions = $this->optionTexts($this->optionDescriptions, $record);
        $icons        = $this->optionTexts($this->optionIcons, $record) + $this->enumIcons();
        $details      = [];

        // A list, not a map: a map with keys 0..n-1 would reach the browser
        // as an array and lose its values.
        foreach (array_keys($descriptions + $icons) as $value) {
            $details[] = [
                'value'       => (string) $value,
                'description' => $descriptions[$value] ?? null,
                'icon'        => $icons[$value]        ?? null,
            ];
        }

        $data->optionDetails = $details === [] ? null : $details;
    }

    /**
     * @param  array<array-key, string>|Closure $texts
     * @return array<array-key, string>
     */
    private function optionTexts(array|Closure $texts, ?Model $record): array
    {
        return $texts instanceof Closure ? (array) $texts($record) : $texts;
    }

    /**
     * @return array<array-key, string>
     */
    private function enumIcons(): array
    {
        if (! is_string($this->options) || ! is_subclass_of($this->options, HasIcon::class) || ! enum_exists($this->options)) {
            return [];
        }

        $icons = [];

        foreach ($this->options::cases() as $case) {
            $icon = $case->getIcon();

            if ($icon !== null) {
                $icons[$case instanceof \BackedEnum ? $case->value : $case->name] = $icon;
            }
        }

        return $icons;
    }
}
