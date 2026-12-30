<?php

declare(strict_types=1);

namespace Happones\Kinetix\Tests\Feature;

use Happones\Kinetix\Forms\Components\Checkbox;
use Happones\Kinetix\Forms\Components\Fieldset;
use Happones\Kinetix\Forms\Components\Placeholder;
use Happones\Kinetix\Forms\Components\Section;
use Happones\Kinetix\Forms\Components\TextInput;
use Happones\Kinetix\Forms\Components\Toggle;
use Happones\Kinetix\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use InvalidArgumentException;

/**
 * The detail behind the icon beside a label: `help()` and `helpStates()`.
 */
class FieldHelpTest extends TestCase
{
    public function test_a_field_without_help_sends_none(): void
    {
        $this->assertNull(TextInput::make('email')->toData('create')->help);
        $this->assertNull(TextInput::make('email')->help(null)->toData('create')->help);
        $this->assertNull(TextInput::make('email')->help(fn (): string => '  ', title: 'Alone')->toData('create')->help);
    }

    public function test_the_text_is_markdown_that_cannot_run_script(): void
    {
        $html = TextInput::make('email')
            ->help('Goes to the **owner**. <script>alert(1)</script>[x](javascript:alert(1))')
            ->toData('create')->help->html;

        $this->assertStringContainsString('<strong>owner</strong>', $html);
        $this->assertStringNotContainsString('script', $html);
    }

    public function test_every_text_may_come_from_the_record(): void
    {
        $user = (new User)->forceFill(['name' => 'Ana']);
        $help = Toggle::make('renew')
            ->help(fn (User $u): string => "For {$u->name}", title: fn (User $u): string => $u->name, url: fn (): string => '/help', urlLabel: 'Read')
            ->helpStates(on: fn (User $u): string => "{$u->name} pays", off: 'Ends', onLabel: 'Yes', offLabel: 'No')
            ->toData('edit', $user)->help;

        $this->assertSame("<p>For Ana</p>\n", $help->html);
        $this->assertSame(['Ana', '/help', 'Read', 'Ana pays', 'Ends', 'Yes', 'No'], [$help->title, $help->url, $help->urlLabel, $help->on, $help->off, $help->onLabel, $help->offLabel]);
    }

    public function test_only_a_link_that_navigates_is_sent(): void
    {
        $url = fn (string $url): ?string => TextInput::make('a')->help('x', url: $url)->toData('create')->help->url;

        foreach (['https://example.test/a', '/help', '#terms', '?tab=a', 'mailto:help@example.test'] as $good) {
            $this->assertSame($good, $url($good));
        }

        foreach (['javascript:alert(1)', ' JavaScript:alert(1)', 'data:text/html,x'] as $bad) {
            $this->assertNull($url($bad));
        }
    }

    public function test_states_need_no_other_text(): void
    {
        $help = Checkbox::make('terms')->helpStates(off: 'Nothing is sent.')->toData('create')->help;

        $this->assertNull($help->html);
        $this->assertSame([null, 'Nothing is sent.'], [$help->on, $help->off]);
    }

    public function test_the_look_is_the_apps_unless_the_field_says(): void
    {
        config()->set('kinetix.forms.help', ['icon' => 'info', 'side' => 'right', 'width' => 'lg', 'hover' => false]);

        $app = TextInput::make('a')->help('x')->toData('create')->help;
        $this->assertSame(['info', 'right', 'lg', false], [$app->icon, $app->side, $app->width, $app->hover]);

        $own = TextInput::make('a')->help('x', icon: 'book', side: 'bottom', width: 'sm')->toData('create')->help;
        $this->assertSame(['book', 'bottom', 'sm'], [$own->icon, $own->side, $own->width]);
    }

    public function test_an_unknown_side_or_width_is_the_developers_mistake(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TextInput::make('a')->help('x', width: 'huge');
    }

    public function test_headings_and_placeholders_take_help_too(): void
    {
        foreach ([Section::make('Billing'), Fieldset::make('Billing'), Placeholder::make('Total')] as $component) {
            $this->assertSame("<p>Why</p>\n", $component->help('Why')->toData('create')->help->html, $component::class);
        }
    }
}
