<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Components;

use Closure;
use Happones\Kinetix\Data\FormFieldData;
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Forms\Rules\InOptions;
use Happones\Kinetix\Forms\SearchScope;
use Happones\Kinetix\Query\SearchMode;
use Happones\Kinetix\Support\ConfigCallback;
use Happones\Kinetix\Support\Contracts\HasLabel;
use Happones\Kinetix\Support\Contracts\ResolvesRelationships;
use Happones\Kinetix\Support\DescriptorAudience;
use Happones\Kinetix\Support\SignedDescriptor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;

class Select extends Field implements ResolvesRelationships
{
    /**
     * @var array<string, string>|Closure|string
     */
    protected array|Closure|string $options = [];

    protected bool|Closure $searchable = false;

    /** @var class-string<Model>|null */
    protected ?string $searchModel = null;

    protected string $searchLabelColumn = 'name';

    /** @var array<int, string> */
    protected array $searchColumns = ['name'];

    protected ?SearchMode $searchMode = null;

    protected string $searchValueColumn = 'id';

    /** @var class-string<Model>|null The model that owns this field. */
    protected ?string $ownerModel = null;

    protected ?string $relationshipName = null;

    protected string $relationshipTitleColumn = 'name';

    /** @var Closure|class-string|null */
    protected Closure|string|null $modifyRelationshipQuery = null;

    /**
     * Constraints bounding the remote-search query.
     *
     * @var array<string, mixed>
     */
    protected array $searchScope = [];

    protected bool $teamScoped = true;

    protected bool $teamScopeGlobal = false;

    /**
     * Opt this field out of the automatic team bound. With teams on, a remote
     * select only returns the active team's rows (`kinetix.search.team_scope`);
     * call this for a picker that is meant to span teams (a platform console),
     * and bound it yourself with `searchScope()` or a query modifier. Sealed
     * into the field's descriptor.
     */
    public function withoutTeamScope(): static
    {
        $this->teamScoped = false;

        return $this;
    }

    /**
     * Keep the rows with no team visible next to the active team's, for a
     * catalog where NULL means "shared by every team". Without it a table
     * that is not a Kinetix model nor the role model is bounded to the team's
     * own rows. Sealed into the descriptor.
     */
    public function teamScopeIncludesGlobal(): static
    {
        $this->teamScopeGlobal = true;

        return $this;
    }

    /**
     * Bound which records remote search may return.
     *
     * With teams on, the active team is bound for you (see
     * `kinetix.search.team_scope`); a constraint on the team column here wins
     * over it. Use this for any other equality bound:
     *
     *     Select::make('project_id')
     *         ->relationship('project', 'name')
     *         ->searchable()
     *         ->searchScope(['archived' => false])
     *
     * For anything a plain equality can't express, use a query modifier instead.
     *
     * @param array<string, mixed> $constraints
     */
    public function searchScope(array $constraints): static
    {
        $this->searchScope = $constraints;

        return $this;
    }

    /**
     * @param class-string<Model> $modelClass
     */
    public function forModel(string $modelClass): static
    {
        $this->ownerModel = $modelClass;

        return $this;
    }

    /**
     * Draw the options from an Eloquent relationship (Filament-compatible).
     *
     * The relation already names the related model and its key, so this replaces
     * repeating them in `options()` / `searchUsing()`:
     *
     *     Select::make('author_id')->relationship('author', 'name');
     *     Select::make('author_id')->relationship('author', 'name', fn ($q) => $q->where('active', true));
     *
     * Inherited by {@see CheckboxList} and {@see Radio}. For a BelongsToMany the
     * options are the same — persisting the pivot stays the host's job.
     *
     * The owning model comes from the Form (`Form::model()`, or inferred from the
     * record it was filled with); without one the relation can't be resolved and
     * the field falls back to whatever `options()` holds.
     *
     * @param Closure|class-string|null $modifyQueryUsing A closure, or the
     *                                                    class-string of an invokable class. Only the class-string form
     *                                                    survives into a remote-search token — see {@see searchable()}.
     */
    public function relationship(string $name, string $titleColumn = 'name', Closure|string|null $modifyQueryUsing = null): static
    {
        if (is_string($modifyQueryUsing) && ! (class_exists($modifyQueryUsing) && method_exists($modifyQueryUsing, '__invoke'))) {
            throw new \InvalidArgumentException(sprintf(
                'The relationship query modifier of the "%s" field must be a Closure or the class-string of an invokable class; got "%s".',
                $this->name,
                $modifyQueryUsing,
            ));
        }

        $this->relationshipName        = $name;
        $this->relationshipTitleColumn = $titleColumn;
        $this->modifyRelationshipQuery = $modifyQueryUsing;

        return $this;
    }

    protected function getType(): string
    {
        return 'select';
    }

    /**
     * Set the dropdown options.
     *
     * @param array<array-key, string>|Closure|string $options
     */
    public function options(array|Closure|string $options): static
    {
        $this->options = $options;

        return $this;
    }

    /**
     * Render the select as a searchable combobox. With no remote source the
     * provided options are filtered client-side.
     */
    public function searchable(bool|Closure $condition = true): static
    {
        $this->searchable = $condition;

        return $this;
    }

    /**
     * Search a model remotely (server-filtered, debounced & lazy on the client).
     * The descriptor is encrypted into a token, so only this declared model and
     * columns can ever be queried — never arbitrary input.
     *
     * @param class-string<Model> $model
     * @param array<int, string>  $searchColumns
     */
    public function searchUsing(string $model, string $labelColumn = 'name', array $searchColumns = ['name'], string $valueColumn = 'id'): static
    {
        $this->searchModel       = $model;
        $this->searchLabelColumn = $labelColumn;
        $this->searchColumns     = $searchColumns;
        $this->searchValueColumn = $valueColumn;
        $this->searchable        = true;

        return $this;
    }

    /**
     * How the remote search matches the term: `SearchMode::Prefix` for an
     * index-friendly "starts with", `Exact`, or `FullText`. Sealed into the
     * token, so the browser cannot choose it; a token without it (minted
     * before this existed) is `Contains`. Only the comparison changes: the
     * team and scope bounds of the lookup are untouched.
     */
    public function searchMode(SearchMode $mode): static
    {
        $this->searchMode = $mode;

        return $this;
    }

    /**
     * Eagerly load the relation's rows as `key => title`.
     *
     * Capped: a relation with a large table would otherwise put every row in the
     * page payload. Past the cap, declare the field `searchable()` so the
     * options are fetched on demand instead.
     *
     * @return array<string, string>
     */
    protected function resolveRelationshipOptions(): array
    {
        $query = $this->relatedQuery();

        if ($query === null) {
            return [];
        }

        $limit   = (int) config('kinetix.forms.relationship_options_limit', 200);
        $options = [];

        foreach ($query->limit($limit)->get() as $row) {
            $options[(string) $row->getKey()] = (string) data_get($row, $this->relationshipTitleColumn);
        }

        return $options;
    }

    /**
     * The related model's query with the relationship modifier applied, or null
     * when there is no owning model to resolve the relation against.
     *
     * @return Builder<Model>|null
     */
    protected function relatedQuery(): mixed
    {
        if ($this->relationshipName === null || $this->ownerModel === null) {
            return null;
        }

        $owner = new $this->ownerModel;

        if (! method_exists($owner, $this->relationshipName)) {
            return null;
        }

        $query = $owner->{$this->relationshipName}()->getRelated()->newQuery();

        SearchScope::apply($query, $this->searchScope, null, $this->teamScoped, $this->teamScopeGlobal);

        if ($this->modifyRelationshipQuery !== null) {
            $modifier = $this->modifyRelationshipQuery instanceof Closure
                ? $this->modifyRelationshipQuery
                : ConfigCallback::resolve($this->modifyRelationshipQuery);

            if ($modifier !== null) {
                SearchScope::modify($query, $modifier);
            }
        }

        return $query;
    }

    public function toData(string $operation, ?Model $record = null): ?FormFieldData
    {
        $data = parent::toData($operation, $record);

        if ($data === null) {
            return null;
        }

        $data->isSearchable = $this->searchable instanceof Closure
            ? (bool) ($this->searchable)($record)
            : $this->searchable;

        $descriptor = $this->searchDescriptor();

        if ($descriptor !== null) {
            $data->searchToken = Crypt::encrypt($descriptor);
        }

        return $data;
    }

    /**
     * The encrypted descriptor the search endpoint runs against.
     *
     * `searchUsing()` states it directly; a searchable `relationship()` derives
     * it from the relation — the related class and its title column — so the two
     * never disagree.
     *
     * The relationship modifier only travels when it is an **invokable
     * class-string**: the token has to survive a round trip to the browser, and
     * a closure cannot be serialized. A closure therefore shapes the eagerly
     * loaded options but not the remote search, which is why the class-string
     * form exists.
     *
     * @return array<string, mixed>|null
     */
    protected function searchDescriptor(): ?array
    {
        if ($this->searchModel !== null) {
            return $this->bindDescriptor([
                'model'   => $this->searchModel,
                'label'   => $this->searchLabelColumn,
                'columns' => $this->searchColumns,
                'value'   => $this->searchValueColumn,
            ] + $this->modeClaim());
        }

        if ($this->relationshipName === null || $this->ownerModel === null || $this->searchable === false) {
            return null;
        }

        $owner = new $this->ownerModel;

        if (! method_exists($owner, $this->relationshipName)) {
            return null;
        }

        $related = $owner->{$this->relationshipName}()->getRelated();

        return $this->bindDescriptor([
            'model'    => $related::class,
            'label'    => $this->relationshipTitleColumn,
            'columns'  => [$this->relationshipTitleColumn],
            'value'    => $related->getKeyName(),
            'modifier' => is_string($this->modifyRelationshipQuery) ? $this->modifyRelationshipQuery : null,
        ] + $this->modeClaim());
    }

    /**
     * The sealed search mode claim: absent for the default, so existing tokens
     * and their descriptors are unchanged.
     *
     * @return array<string, string>
     */
    protected function modeClaim(): array
    {
        return $this->searchMode === null ? [] : ['mode' => $this->searchMode->value];
    }

    /**
     * Attach the scope and the binding claims ({@see SignedDescriptor}: user,
     * team, expiry), so a descriptor lifted from another user's payload — or
     * another team's page — can't be replayed.
     *
     * @param  array<string, mixed> $descriptor
     * @return array<string, mixed>
     */
    protected function bindDescriptor(array $descriptor): array
    {
        $descriptor += ['scope' => $this->searchScope];

        if (! $this->teamScoped) {
            $descriptor['team_scope'] = false;
        }

        if ($this->teamScopeGlobal) {
            $descriptor['team_scope_global'] = true;
        }

        return SignedDescriptor::bind($descriptor, DescriptorAudience::Search);
    }

    /**
     * Get options list for frontend.
     *
     * @return array<string, string>|null
     */
    protected function getFieldOptions(?Model $record = null): ?array
    {
        // Remote: ship only the currently-selected option (so the combobox can
        // display it); the rest are fetched via the search endpoint.
        if ($this->searchModel !== null) {
            return $this->resolveSelectedOption($record);
        }

        if ($this->relationshipName !== null) {
            return $this->resolveRelationshipOptions();
        }

        if ($this->options instanceof Closure) {
            return $this->evaluate($this->options, $record);
        }

        if (is_string($this->options) && is_subclass_of($this->options, \UnitEnum::class)) {
            $options = [];
            foreach ($this->options::cases() as $case) {
                $label = ($case instanceof HasLabel || method_exists($case, 'getLabel'))
                    ? $case->getLabel()
                    : ($case instanceof \BackedEnum ? $case->value : $case->name);

                $value                    = $case instanceof \BackedEnum ? $case->value : $case->name;
                $options[(string) $value] = $label;
            }

            return $options;
        }

        return $this->options;
    }

    /**
     * The rule a strict form holds this field to: membership in the options,
     * or — for a `relationship()` — a query on the related table, because the
     * eager options are capped and would refuse valid ids past the cap. Null
     * when nothing can be enforced (remote search).
     *
     * @internal Backs {@see Form::strictOptions()}.
     */
    public function strictOptionRule(?Model $record = null): ?InOptions
    {
        if ($this->searchModel !== null) {
            return null;
        }

        $query = $this->relationshipName !== null ? $this->relatedQuery() : null;

        if ($query !== null) {
            $key = $query->getModel()->getKeyName();

            return new InOptions(null, static fn (array $ids): Collection => (clone $query)->whereKey($ids)->pluck($key), $this->holdsSeveralOptions());
        }

        return new InOptions($this->allowedOptionKeys($record), list: $this->holdsSeveralOptions());
    }

    /**
     * Whether the field's value is a list of option keys (a checkbox list)
     * rather than one key. A strict form refuses a list for a one-key field.
     */
    protected function holdsSeveralOptions(): bool
    {
        return false;
    }

    /**
     * The option keys a submission may hold, as strings, with option groups
     * flattened; null when they cannot be enumerated (remote search).
     *
     * @internal Backs {@see Form::strictOptions()}.
     *
     * @return array<int, string>|null
     */
    public function allowedOptionKeys(?Model $record = null): ?array
    {
        if ($this->searchModel !== null) {
            return null;
        }

        $keys = [];

        $collect = static function (array $options) use (&$collect, &$keys): void {
            foreach ($options as $key => $label) {
                if (is_array($label)) {
                    $collect($label);

                    continue;
                }

                $keys[(string) $key] = true;
            }
        };

        $collect($this->getFieldOptions($record) ?? []);

        return array_map('strval', array_keys($keys));
    }

    /**
     * @return array<string, string>
     */
    protected function resolveSelectedOption(?Model $record): array
    {
        $value = $record !== null ? data_get($record, (string) $this->name) : null;

        if ($value === null || $value === '' || $this->searchModel === null) {
            return [];
        }

        $row = SearchScope::apply($this->searchModel::query(), $this->searchScope, null, $this->teamScoped, $this->teamScopeGlobal)
            ->where($this->searchValueColumn, $value)
            ->first();

        if ($row === null) {
            return [];
        }

        return [(string) $value => (string) data_get($row, $this->searchLabelColumn)];
    }
}
