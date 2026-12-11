<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Carbon\CarbonImmutable;
use Happones\Kinetix\Forms\Components\Component;
use Happones\Kinetix\Forms\Components\Field;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Support\KinetixTimezone;
use Illuminate\Validation\ValidationException;
use ReflectionProperty;

/**
 * Runs a report's {@see Report::parameterSchema()} through the forms engine:
 * the form the launcher and the schedule editor show, the validation of what
 * they send, the dates a {@see ReportPeriod} resolves to when a run is
 * created, and the summary the runs table shows.
 *
 * @internal
 */
final class ReportParameters
{
    /**
     * The parameters form filled with `$values` (the fields' defaults when
     * empty), or null for a report that asks for none.
     *
     * @param array<string, mixed> $values
     */
    public static function form(Report $report, array $values = []): ?Form
    {
        $schema = $report->parameterSchema();

        if ($schema === []) {
            return null;
        }

        return Form::make()
            ->schema($schema)
            ->operation('create')
            ->strictOptions()
            ->fill($values);
    }

    /**
     * What a launch or a schedule may store. A report with a schema keeps
     * only its fields' validated state and answers a bad value with a 422
     * keyed `parameters.<name>`; one without keeps the client's parameters
     * minus the reserved keys, as before.
     *
     * @param array<array-key, mixed> $input
     *
     * @throws ValidationException
     *
     * @return array<array-key, mixed>
     */
    public static function validate(Report $report, array $input): array
    {
        $input = Report::clientParameters($input);
        $form  = self::form($report);

        if ($form === null) {
            return $input;
        }

        $validator = $form->makeValidator($input);

        if ($validator->fails()) {
            $messages = [];

            foreach ($validator->errors()->messages() as $key => $errors) {
                $messages['parameters.'.$key] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }

        return Report::clientParameters($form->getState($input));
    }

    /**
     * Replace each period preset with the days it means now, in the report's
     * timezone for the run's team: `{preset, from, to, timezone}`. A period
     * already resolved (a retry) keeps its days.
     *
     * @param  array<array-key, mixed> $parameters
     * @return array<array-key, mixed>
     */
    public static function resolve(Report $report, array $parameters, int|string|null $teamId): array
    {
        foreach (self::fields($report->parameterSchema()) as $field) {
            $name = $field->getName();

            if (! $field instanceof ReportPeriod || ! is_string($parameters[$name] ?? null)) {
                continue;
            }

            $preset = ReportPeriodPreset::tryFrom($parameters[$name]);

            if ($preset === null) {
                continue;
            }

            $zone        = $report->periodTimezone($teamId) ?? KinetixTimezone::default();
            [$from, $to] = $preset->range(CarbonImmutable::now($zone));

            $parameters[$name] = [
                'preset'   => $preset->value,
                'from'     => $from->toDateString(),
                'to'       => $to->toDateString(),
                'timezone' => $zone,
            ];
        }

        return $parameters;
    }

    /**
     * "Period: Previous week (2026-12-07 – 2026-12-13) · Branch: North", in
     * the schema's order, for the runs table. Null when nothing to say.
     *
     * @param array<array-key, mixed> $parameters
     */
    public static function describe(Report $report, array $parameters): ?string
    {
        $parts = [];

        foreach (self::fields($report->parameterSchema()) as $field) {
            $value = $parameters[$field->getName()] ?? null;

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $data    = $field->toArray('create');
            $parts[] = ((string) ($data['label'] ?? $field->getName())).': '.self::display($field, $value, (array) ($data['options'] ?? []));
        }

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * @param array<array-key, mixed> $options
     */
    protected static function display(Field $field, mixed $value, array $options): string
    {
        if ($field instanceof ReportPeriod && is_array($value)) {
            $preset = ReportPeriodPreset::tryFrom((string) ($value['preset'] ?? ''));

            return trim(($preset?->label() ?? '').' ('.($value['from'] ?? '').' – '.($value['to'] ?? '').')');
        }

        if (is_bool($value)) {
            return (string) __($value ? 'kinetix::kinetix.table_group_true' : 'kinetix::kinetix.table_group_false');
        }

        // value => label, or a list of {value, label} (see OptionList).
        if (array_is_list($options) && is_array($options[0] ?? null)) {
            $options = array_column($options, 'label', 'value');
        }

        $labels = array_map(
            static fn (mixed $item): string => is_scalar($item) ? (string) ($options[$item] ?? $item) : (string) json_encode($item),
            is_array($value) ? $value : [$value],
        );

        return implode(', ', $labels);
    }

    /**
     * Every field of the schema, layouts (Section, Grid…) included.
     *
     * @param  array<int, Component> $components
     * @return list<Field>
     */
    protected static function fields(array $components): array
    {
        $fields = [];

        foreach ($components as $component) {
            if ($component instanceof Field) {
                $fields[] = $component;

                continue;
            }

            $children = property_exists($component, 'schema')
                ? (new ReflectionProperty($component, 'schema'))->getValue($component)
                : null;

            if (is_array($children)) {
                array_push($fields, ...self::fields($children));
            }
        }

        return $fields;
    }
}
