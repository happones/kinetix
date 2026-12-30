<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Unit;

use Happones\Kinetix\Forms\Components\CheckboxList;
use Happones\Kinetix\Forms\Components\Radio;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Support\Contracts\HasIcon;
use Happones\Kinetix\Support\Contracts\HasLabel;
use Happones\Kinetix\Tests\TestCase;
use InvalidArgumentException;

enum OptionCardsBusiness: string implements HasIcon, HasLabel
{
    case Store = 'store';
    case Solo  = 'solo';

    public function getLabel(): ?string
    {
        return ucfirst($this->value);
    }

    public function getIcon(): ?string
    {
        return $this === self::Store ? 'store' : null;
    }
}

class OptionCardsTest extends TestCase
{
    public function test_radio_cards_carry_their_details(): void
    {
        $data = Radio::make('plan')
            ->options(['solo' => 'Solo', 'team' => 'Team'])
            ->optionDescriptions(['team' => 'Up to ten people'])
            ->optionIcons(['solo' => 'user', 'team' => 'users'])
            ->cards(3)
            ->toData('create');

        $this->assertSame('choice-cards', $data->type);
        $this->assertFalse($data->isMultiple);
        $this->assertSame(3, $data->columns);
        $this->assertSame([
            ['value' => 'team', 'description' => 'Up to ten people', 'icon' => 'users'],
            ['value' => 'solo', 'description' => null, 'icon' => 'user'],
        ], $data->optionDetails);
    }

    public function test_without_cards_nothing_changes(): void
    {
        $radio = Radio::make('plan')->options(['a' => 'A'])->optionIcons(['a' => 'user'])->toData('create');
        $list  = CheckboxList::make('plans')->options(['a' => 'A'])->toData('create');

        $this->assertSame('radio', $radio->type);
        $this->assertNull($radio->optionDetails);
        $this->assertSame('checkbox-list', $list->type);
    }

    public function test_checkbox_list_cards_keep_the_list_rules(): void
    {
        $data = CheckboxList::make('places')
            ->options(['shop' => 'Shop', 'web' => 'Web'])
            ->rules(['min:1'])
            ->cards()
            ->toData('create');

        $this->assertSame('choice-cards', $data->type);
        $this->assertTrue($data->isMultiple);
        $this->assertSame(2, $data->columns);
        $this->assertSame('array', $data->constraints['kind']);
        $this->assertNull($data->optionDetails);
    }

    public function test_numeric_option_values_stay_attached_to_their_details(): void
    {
        $data = Radio::make('size')->options([0 => 'S', 1 => 'M'])->optionDescriptions(fn () => [0 => 'Small', 1 => 'Medium'])->cards()->toData('create');

        $this->assertSame(['0', '1'], array_column($data->optionDetails, 'value'));
    }

    public function test_enum_icons_are_used_and_can_be_replaced(): void
    {
        $icons = static fn (Radio $radio): array => array_column($radio->cards()->toData('create')->optionDetails ?? [], 'icon', 'value');

        $this->assertSame(['store' => 'store'], $icons(Radio::make('kind')->options(OptionCardsBusiness::class)));
        $this->assertSame(
            ['store' => 'package', 'solo' => 'user'],
            $icons(Radio::make('kind')->options(OptionCardsBusiness::class)->optionIcons(['store' => 'package', 'solo' => 'user'])),
        );
    }

    public function test_strict_options_still_refuse_an_unknown_card(): void
    {
        $form = Form::make()->strictOptions()->schema([
            Radio::make('kind')->options(['a' => 'A'])->cards(),
        ]);

        $this->assertTrue(validator(['kind' => 'a'], $form->getValidationRules())->passes());
        $this->assertFalse(validator(['kind' => 'zzz'], $form->getValidationRules())->passes());
    }

    public function test_columns_out_of_range_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Radio::make('kind')->cards(0);
    }
}
