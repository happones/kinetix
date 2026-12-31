<?php

declare(strict_types=1);

namespace Happones\Kinetix\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FormFieldData extends Data
{
    /**
     * @param array<string, mixed>|int|string|null $columnSpan
     * @param array<int|string, mixed>|null        $options                     value => label, or a list of {value, label} when JS would reorder the keys (see OptionList)
     * @param array<string, string>|null           $extraAttributes
     * @param array<string, string>|null           $extraInputAttributes
     * @param array<string, string>|null           $extraFieldWrapperAttributes
     * @param array<int, FormFieldData>|null       $schema
     */
    public function __construct(
        public string $type,
        public ?string $name = null,
        public ?string $label = null,
        public mixed $columnSpan = 'full',
        public ?string $placeholder = null,
        public mixed $defaultValue = null,
        public bool $isDisabled = false,
        public bool $isRequired = false,
        public bool $isLive = false,
        public ?int $debounce = null,
        public ?string $prefix = null,
        public ?string $suffix = null,
        public ?string $inputType = null,
        public bool $isCopyable = false,
        public bool $isRevealable = false,
        public bool $isInline = false,
        /** CheckboxList: a "Select all" checkbox above the options. */
        public bool $isBulkToggleable = false,
        public ?array $options = null,
        // Select searchable (combobox). `searchToken` (when set) points the
        // search box at a remote, server-filtered source.
        public bool $isSearchable = false,
        public ?string $searchToken = null,
        public ?array $extraAttributes = null,
        public ?array $extraInputAttributes = null,
        public ?array $extraFieldWrapperAttributes = null,
        // Layout components specific
        public ?array $schema = null,
        public ?string $heading = null,
        public ?string $description = null,
        /** @var int|array<string, int>|null */
        public int|array|null $columns = null,
        public ?string $icon = null,
        // Wizard step specific — accent color for its indicator once active/complete.
        public ?string $color = null,
        // Placeholder content (read-only display component).
        public ?string $content = null,
        // Wizard layout: indicator variant + optional gating slug.
        public ?string $variant = null,
        public ?string $orientation = null,
        public ?bool $fullWidth = null,
        // How each step's indicator + label are arranged: inline | stacked | tooltip.
        public ?string $stepLayout = null,
        public ?string $slug = null,
        // Repeater specific
        public ?int $minItems = null,
        public ?int $maxItems = null,
        public ?string $addActionLabel = null,
        // Table repeater specific
        public bool $autosave = false,
        public ?string $autosaveToken = null,
        public ?array $summarize = null,
        public bool $exportable = false,
        // File upload specific
        public bool $isMultiple = false,
        public ?array $acceptedFileTypes = null,
        public ?int $maxSize = null,
        public bool $isImage = false,
        public ?int $maxFiles = null,
        public ?string $uploadToken = null,
        /** File upload: stored path => the URL it previews through (resolved on its disk). */
        public ?array $previewUrls = null,
        // Media library specific
        public ?string $mediaCollection = null,
        public ?array $mediaConversions = null,
        public bool $isReorderable = false,
        // Date / DateTime picker specific — shadcn calendar by default.
        public bool $useCalendar = false,
        public ?string $dateLocale = null,
        public int $minuteStep = 5,
        /** Null: the picker follows the locale's clock (TimePicker, DateTimePicker). */
        public ?bool $hour12 = false,
        /** Date/time pickers: commit only via the Apply button (draft until then). */
        public bool $confirm = false,
        /** DatePicker: show a Today shortcut in the popover footer. */
        public bool $showToday = false,
        /** Date/time pickers: mark today, this month/year or the current time. */
        public bool $highlightCurrent = true,
        /** DatePicker: whether picking a date closes the popover. */
        public bool $closeOnSelect = true,
        /** Date/time pickers: IANA timezone the Today/Now presets read the clock in. */
        public ?string $timezone = null,
        /** Date/time pickers: type the value over a mask, the picker on a button. */
        public bool $typed = false,
        /** The typed mask's format (`dd/mm/yyyy`); null = the reader's locale order. */
        public ?string $inputFormat = null,
        // Native-style range bounds (date/month/week/year pickers).
        public ?string $minValue = null,
        public ?string $maxValue = null,
        // Range-calendar specific (DateRangePicker).
        public int $numberOfMonths = 1,
        public ?string $weekdayFormat = null,
        public bool $fixedWeeks = false,
        // First day of week for the WeekPicker (0=Sun … 6=Sat).
        public ?int $weekStartsOn = null,
        // AddressPicker — which sub-fields to show, in order.
        public ?array $addressFields = null,
        // AddressPicker — the sub-fields that can't be left blank.
        public ?array $addressRequired = null,
        // AddressPicker — signed token of the location provider (locations mode).
        public ?string $addressLocations = null,
        // AddressPicker — the provider lists neighborhoods (a postal-code provider).
        public bool $addressNeighborhoods = false,
        // AddressPicker — typing the postal code fills state, city and neighborhoods.
        public bool $addressPostalCodeLookup = false,
        // RichEditor — which editor driver to render (basic|tiptap|markdown).
        public ?string $editor = null,
        // NumberField / Slider — {min,max,step,format,currency,decimals,locale}.
        public ?array $numberConfig = null,
        // Rating — {max,allowHalf}.
        public ?array $ratingConfig = null,
        // PinInput — {length,mask,otp,type}.
        public ?array $pinConfig = null,
        // SlugInput — {from,separator}.
        public ?array $slugConfig = null,
        // SignaturePad — {penColor,backgroundColor,height}.
        public ?array $signatureConfig = null,
        // PhoneInput — {defaultCountry, countries:[{code,name,dial}]}.
        public ?array $phoneConfig = null,
        // GeneratorInput — {kind, length, charset flags, pinMode, pattern,
        // separator, copyable, revealable}. Drives the value generator UI.
        public ?array $generatorConfig = null,
        // MapPicker — {driver, settings, center, zoom, pointZoom, height,
        // geocodeToken, searchable, geocodeFrom, myLocation,
        // preciseWithin, radius}.
        public ?array $mapConfig = null,
        // A field type of the app's own: what its Field::clientFieldConfig()
        // returns, for the component registered for that type.
        public ?array $fieldConfig = null,
        // Client-side conditional rules keyed by effect (visible/hidden/
        // required/disabled); each is {field, operator, value}. Evaluated live
        // by KinetixForm against the current form state. Null = unconditional.
        public ?array $conditions = null,
        // What the field's validation rules ask of the value, for the browser
        // to say before the server does: lengths, ranges, formats, character
        // sets, other fields to compare with. See FieldConstraints.
        public ?array $constraints = null,
        // Tabs / Wizard — the query param the open tab/step persists in (null
        // = not persisted), and each Tab / Step's key in it.
        public ?string $queryParam = null,
        public ?string $urlKey = null,
        // A stored value exists that the server deliberately doesn't send (a
        // write-only field, a hidden or confidential attribute): the field
        // renders empty, and leaving it blank keeps the stored value.
        public bool $isWithheld = false,
        // The withheld value may be removed: submitting the field as
        // `Form::CLEAR_SENTINEL` clears it (a write-only field with its own
        // stored value that is not required).
        public bool $isClearable = false,
        // The detail behind the help icon beside the label or heading.
        public ?FieldHelpData $help = null,
        // Guided wizard: its progress line, and per step the skip and the
        // main button's text.
        public ?bool $hasProgressLine = null,
        public bool $isSkippable = false,
        public ?string $continueLabel = null,
        /** Choice cards: a list of {value, description, icon}. */
        public ?array $optionDetails = null,
    ) {}
}
