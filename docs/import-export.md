# Kinetix Import / Export

A queue-backed import pipeline with a **three-step wizard**: choose a file, confirm the column mapping Kinetix guessed for you, review a sample and start. The import runs on the queue and notifies the user when it finishes.

It is built to stay cheap on files of any size. Previewing reads a **sample**, never the file: the reader stops at the configured row limit, the row count is counted rather than parsed, and the queued job **streams** the file row by row. A million-row upload costs the dialog the same as a ten-row one.

> Excel (`.xls`/`.xlsx`) support uses `phpoffice/phpspreadsheet`. CSV/TSV are parsed natively.
> **Export** is documented in §7.

---

## 1. Architecture

```mermaid
graph LR
    subgraph Frontend
        A[KinetixImporter.vue] -->|upload file + options| B
        A -->|re-parse options| C
        A -->|mapping + start| D
    end
    subgraph Backend
        B[POST imports/upload] --> P[ImportPreviewData]
        C[POST imports/preview] --> P
        D[POST imports/start] --> J[ImportProcessor Job]
        P -->|headers, sample rows, columns, autoMapping| A
        J -->|per-row validate + importRow| M[(Model)]
        J -->|on finish| N[Kinetix Notification]
    end
```

| Piece | Responsibility |
|---|---|
| `Importer` (abstract) | Declares target columns, the model, per-row import, queue/chunk config |
| `ImportColumn` | A target column: label, required, rules, alias guesses, value casting |
| `FileReader` | Streams CSV (native) and Excel (phpspreadsheet) — bounded, never whole-file |
| `ImportController` | `upload` / `preview` / `start` endpoints |
| `ImportProcessor` | Queued job: streams rows, validates, imports, notifies, cleans up |
| `KinetixImporter.vue` | The wizard (file → mapping → review), and its subcomponents in `components/Importer/` |
| `KinetixImportModal.vue` | Picks the dialog surface (modal / full-screen modal / sheet) |

---

## 2. Defining an Importer

```php
namespace App\Kinetix\Importers;

use App\Models\Contact;
use Happones\Kinetix\Imports\Importer;
use Happones\Kinetix\Imports\ImportColumn;

class ContactImporter extends Importer
{
    protected static ?string $model = Contact::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->guess(['nombre', 'full name'])
                ->requiredMapping(),

            ImportColumn::make('email')
                ->guess(['e-mail', 'correo'])
                ->rules(['email'])
                ->castStateUsing(fn ($value) => strtolower(trim((string) $value))),

            ImportColumn::make('phone')
                ->guess(['celular', 'mobile', 'tel']),
        ];
    }

    // Optional: upsert instead of insert by resolving an existing record.
    public function resolveRecord(array $data): ?\Illuminate\Database\Eloquent\Model
    {
        return Contact::firstOrNew(['email' => $data['email'] ?? null]);
    }
}
```

### `ImportColumn` API

| Method | Description |
|---|---|
| `::make(string $name)` | Target attribute (matches the model column) |
| `->label(string)` | Display label (auto-generated from the name otherwise) |
| `->labelKey(string $key)` | Label from a translation key: the template is written in the user's language, and a header in **any** configured locale maps back (see [Translated templates](#translated-templates)) |
| `->requiredMapping(bool = true)` | The user must map a source column before starting |
| `->rules(array\|string\|object)` | Validation rules for the cell, in any shape `Validator::make()` accepts: `'required\|string'`, a list, rule objects, closures |
| `->aliases(array)` | Extra header names used for **automatic** mapping |
| `->guess(array)` | Same as `aliases()` |
| `->sensitive(bool = true)` | Blank this cell in the failed-rows download (passwords, PINs) |
| `->castStateUsing(Closure)` | Transform the validated value before saving |
| `->fillRecordUsing(Closure)` | Custom write onto the record (`fn ($record, $value, $row)`) |
| `->relationship(string $relation, array\|string $matchBy = [])` | Fill a BelongsTo / BelongsToMany from the cell, looked up by each `$matchBy` column in turn (default: the related key) — see [Relationship columns](#relationship-columns) |
| `->relationshipQuery(Closure)` | Bound what a cell may match: `fn (Builder $query, array $context)` — scope it per tenant |
| `->createMissing(bool\|Closure = true)` | Create the related record a cell names when none matches (off by default) |
| `->multiple(string $separator = ',')` | The cell lists several related records (BelongsToMany) |
| `->caseSensitive(bool = true)` | Match text as cased (default: case-insensitive) |

### `Importer` API

| Method | Description |
|---|---|
| `getColumns(): array` | The target columns (required) |
| `protected static $model` | The model written to (or override `resolveRecord()`) |
| `resolveRecord(array $data): ?Model` | Return an existing record for upsert; `null` inserts (default: looks up `$matchBy`) |
| `protected array $importModes = []` | What the import may do with existing records, offered in the dialog (see [Import modes](#import-modes)) |
| `protected ?ImportMode $defaultImportMode = null` | The preselected mode (null = the first of `$importModes`) |
| `protected array $matchBy = []` | Columns that identify the existing record a row is about (`['sku']`) |
| `protected ?string $activeColumn = null` | Flag Replace sets to false (null = soft deletes, else `active` / `is_active`) |
| `query(): Builder` | The records the importer may touch — **scope it per tenant** |
| `deactivate(Builder $records): int` | How Replace deactivates a batch of records (override for model events, a status column…) |
| `authorizeMode(?Authenticatable $user, ImportMode $mode): bool` | Refuse a mode for a user (checked when the import starts) |
| `getImportModeLabel/Description(ImportMode $mode): string` | Say a mode in the model's terms |
| `record(array $data): ?Model` | The record the current row updates, resolved **once** per row — read it in a custom `importRow()` |
| `importRow(array $data): void` | Per-row handler (override for custom logic) |
| `prepareRow(array $row): array` | Normalize a row before it is validated (see [Validating rows](#validating-rows)) |
| `rules(array $row, ?Model $record): array` | Per-row rules, with the context and the record the row updates |
| `messages(): array` / `attributes(): array` | Custom messages and `:attribute` names (column labels by default) |
| `after(array $row, ?Model $record): array` | Checks across fields, as a FormRequest's `after()` |
| `protected ?string $validateUsing = null` | Also validate with a FormRequest, a Form class or a Resource |
| `reject(string $reason): never` | Fail the current row with a reason (throws `RowRejected`) |
| `protected ?bool $transactionPerRow = null` | Savepoint per row (null inherits `kinetix.imports.transaction_per_row`) |
| `getUser(): ?Authenticatable` | The user who started the import (set on the worker) |
| `chunkSize(): int` | Rows per DB transaction (default `1000`) |
| `queue(): ?string` | Queue the job runs on (default queue otherwise) |
| `context(Request $request): array` | Request context captured at dispatch, restored on the worker (see below) |
| `getContext(): array` / `$this->context` | Read the restored context inside `importRow()` / `resolveRecord()` |
| `token()` / `fromToken()` | Signed class token passed to/from the frontend |
| `ability(): ?string` | Policy ability required to run the import (null = `create` when the model has a policy) |
| `authorize(?Authenticatable $user): bool` | Override for custom authorization; enforced on every import endpoint |
| `protected bool $downloadableTemplate = true` | Offer a "Download template" link in the import modal |
| `protected ?string $templateFileName = null` | Template filename (null = studly class name, `ProductImporter.csv`; `.csv` is added when missing) |
| `protected ?bool $preview = null` | Show the sample-data table (null inherits `kinetix.imports.preview`) |
| `protected ?int $previewRows = null` | Sample rows — **and the reader's ceiling** (null inherits config) |
| `protected ?int $previewColumns = null` | Columns shown before the rest fold away, `0` = no cap (null inherits config) |
| `protected ?string $layout = null` | `'auto'` \| `'modal'` \| `'fullscreen'` \| `'sheet'` (null inherits config) |
| `protected ?int $fullscreenThreshold = null` | Column count above which `'auto'` goes full screen |
| `protected ?int $maxUploadSize = null` | Upload ceiling in kilobytes (null inherits config) |
| `settings(): ImportSettingsData` | The resolved dialog settings sent to the frontend |
| `isExactMatch(array $headers, array $mapping): bool` | Whether the file lines up one-for-one (see below) |
| `getStartedNotificationBody(): string` | Toast shown when the import is queued (see [Notifications](#_8-notifications-lifecycle-custom-messages)) |
| `getCompletedNotificationTitle/Body(int $imported, int $failed): string` | Completion notification title/body |
| `getFailedNotificationTitle/Body(): string` | Whole-job failure notification title/body |

### Validating rows

Each row is **prepared**, **validated** and **imported** on its own, with the
same pieces a FormRequest has. Column `rules()` cover the simple cases; the
importer's hooks cover the rest:

```php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EmployeeImporter extends Importer
{
    protected static ?string $model = Employee::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('number')->requiredMapping(),
            ImportColumn::make('name')->rules('required|string|max:120'),
            ImportColumn::make('email'),
            ImportColumn::make('born_on'),
            ImportColumn::make('pin')->sensitive(),
        ];
    }

    public function resolveRecord(array $data): ?Model
    {
        return Employee::where('team_id', $this->context['team_id'])
            ->where('number', $data['number'] ?? null)
            ->first();
    }

    // Like prepareForValidation(): the rules check the value that is stored.
    protected function prepareRow(array $row): array
    {
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', (string) ($row['born_on'] ?? ''), $m)) {
            $row['born_on'] = "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return $row;
    }

    // Added to the column rules. Sees the context and the record the row updates.
    protected function rules(array $row, ?Model $record): array
    {
        return [
            'born_on' => ['nullable', 'date_format:Y-m-d'],
            'email'   => ['nullable', 'email', Rule::unique('employees')
                ->where('team_id', $this->context['team_id'])
                ->ignore($record)],
        ];
    }

    protected function messages(): array
    {
        return ['email.unique' => 'Another employee already uses that email.'];
    }

    // Checks across fields, run after the rules.
    protected function after(array $row, ?Model $record): array
    {
        return [function (Validator $validator) use ($row): void {
            if ((float) ($row['sdi'] ?? 0) < (float) ($row['salary'] ?? 0)) {
                $validator->errors()->add('sdi', 'The SDI cannot be below the salary.');
            }
        }];
    }
}
```

- **Order**: `prepareRow()` → the record is resolved (once — `rules()`,
  `after()` and `importRow()` share it; a custom `importRow()` reads it with
  `$this->record($data)`) → validation → `importRow()` with the prepared row.
  `castStateUsing()` runs last, on the validated value.
- **Messages** name each field by its column **label** — the header the user
  sees in their file. `attributes()` overrides them.
- **Every** message of a failed row is reported, not just the first, so one
  pass over the failed-rows file fixes the row.
- **Turning a row down**: `$this->reject('No employee has that number.')` (or
  `throw new RowRejected(...)`) counts the row as **failed** with that reason —
  a bare `return` would count it as imported.
- **Nothing breaks the job**: a bad rule, a database error, anything a row
  throws fails *that row* and the import carries on.

#### Reuse the screen's validation

Point `$validateUsing` at the class the create/edit screen validates with, and
importing can't validate differently from capturing:

```php
class EmployeeImporter extends Importer
{
    protected ?string $validateUsing = StoreEmployeeRequest::class;
    // or a Form class:   EmployeeForm::class
    // or a Resource:     EmployeeResource::class   (its form())
}
```

- A **FormRequest** runs as on its route: `prepareForValidation()`, `rules()`,
  `messages()`, `attributes()`, `after()` and `withValidator()` (never
  `authorize()`). The worker has no HTTP request, so it gets one carrying the
  row: `$this->user()` is whoever started the import, and the record the row
  updates is the route parameter named after the model — `$this->route('employee')`
  for `Employee` — and `$this->route('record')`. So
  `Rule::unique('employees')->ignore($this->route('employee'))` works for
  upserts too.
- A **Form** class or a **Resource** adds every field's rules, messages and
  labels, with the form filled from the record the row updates — a field the
  file leaves out keeps the value it already has. A field the form requires
  and the file never carries fails every row: keep it out of the form, or use
  a FormRequest.
- Column rules, `rules()`, `messages()`, `attributes()` and `after()` still
  apply on top, so the columns only have to map header → field.

#### One row, one savepoint

Rows still commit in chunks (`chunkSize()`), but each row runs in its own
**savepoint**: a row that fails half way — a catalog entry created, the record
never saved — leaves nothing behind, and re-uploading the failed-rows file is
always safe. On PostgreSQL it also keeps one failed statement from aborting the
rest of the chunk. Switch it off per importer (`protected ?bool
$transactionPerRow = false;`) or for the app
(`KINETIX_IMPORT_TRANSACTION_PER_ROW=false`).

#### Secrets in the failed-rows file

The failed-rows CSV hands the user's own cells back so they can fix and
re-upload them. Mark a column `->sensitive()` and its cell is left **blank**
there — a password or PIN typed into a spreadsheet isn't handed back in a
download (the user types it again). Hide the dialog's sample table too with
`protected ?bool $preview = false;`.

### Relationship columns

A file rarely holds foreign keys. A relationship column takes what the user
has — the id **or** the name (or a code, a SKU…) — and finds the related record:

```php
use Illuminate\Database\Eloquent\Builder;

public static function getColumns(): array
{
    return [
        ImportColumn::make('sku')->rules('required'),

        // BelongsTo: "7", "Bebidas" and "bebidas" all find the category.
        ImportColumn::make('category')
            ->relationship('category', ['id', 'name'])
            ->relationshipQuery(fn (Builder $query, array $context) => $query->where('team_id', $context['team_id'])),

        // BelongsToMany: "Oferta, Nuevo" → the two tags, synced after save.
        ImportColumn::make('tags')
            ->relationship('tags', 'name')
            ->multiple(','),

        // Create brands nobody has registered yet (off by default).
        ImportColumn::make('brand')
            ->relationship('brand', ['code', 'name'])
            ->createMissing(fn (string $name, array $context) => ['name' => $name, 'team_id' => $context['team_id']]),
    ];
}
```

- **Match order.** Each `$matchBy` column is tried in turn and the first that
  matches wins; a value is only tried as the related key when it can be one (an
  integer key never matches `"Bebidas"`). Where names look like ids (a category
  called "2024"), put `name` first.
- **Not found / ambiguous.** A cell that matches nothing — or matches **more
  than one** record (two "Botanas") — fails its row, with the reason in the
  failed-rows file: *No Category matches "Panadería".* A multiple cell fails if
  any of its values does. A blank cell clears the relation (`null`, or an empty
  sync).
- **Case.** Text matches case-insensitively by default ("bebidas" finds
  "Bebidas"). On a very large related table, `->caseSensitive()` lets the
  database use the column's index.
- **Tenancy.** `relationshipQuery()` receives the context captured at dispatch
  ([Multi-tenancy](#multi-tenancy-carrying-the-request-context-into-the-queue)).
  Without it a cell can match another tenant's category. The related model's
  global scopes (soft deletes included) apply too.
- **Creating.** `createMissing()` creates the record a cell names when none
  matches: `true` sets the first non-key `$matchBy` column to the cell; a closure
  returns the attributes (tenant included). It is created once and reused by the
  following rows; if the row that created it fails, its savepoint rolls it back
  and the next row creates it again.
- **Writing.** The default `importRow()` sets the BelongsTo foreign key and,
  after saving, **syncs** each BelongsToMany (the file is the record's list). A
  custom `importRow()` finds the resolved key in `$data['category']` (keys, for a
  `multiple()` column) and calls `$this->syncRelationships($record, $data)` after
  saving. `fillRecordUsing()` still overrides the write; `castStateUsing()` runs
  on the cell **before** the lookup, to clean up what is looked up.

#### How it scales

Lookups never run per row. Before each chunk (`chunkSize()`, 1000 rows) the job
collects the chunk's **distinct** cells per relationship column and resolves them
in one query per `$matchBy` column (batched 500 values at a time). Every answer —
found, missing or ambiguous — is cached for the rest of the import, bounded at
20,000 values. 100,000 products in 40 categories cost a handful of queries, not
100,000. Index the `$matchBy` columns of the related table (`categories.name`).

### Import modes

By default an import adds every row (or updates what a custom `resolveRecord()`
returns). An importer can instead let the user choose, in the review step, what
happens to the records already there:

| Mode | Matching row | New row | Records missing from the file |
|---|---|---|---|
| `ImportMode::Create` | fails ("already exists") | created | untouched |
| `ImportMode::Upsert` | updated | created | untouched |
| `ImportMode::Update` | updated | fails ("no match") | untouched |
| `ImportMode::Replace` | updated **and reactivated** | created | **deactivated** |

It is opt-in per importer: list the modes the dialog offers. One mode is applied
without a choice (and still shown); none keeps the behaviour above.

```php
use Happones\Kinetix\Imports\ImportMode;

// A product catalog: update what exists, add the rest.
class ProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    protected array $importModes = [ImportMode::Upsert, ImportMode::Create, ImportMode::Update];

    protected array $matchBy = ['sku'];
}

// A customer list: the file IS the list — whoever isn't in it is deactivated.
class CustomerImporter extends Importer
{
    protected static ?string $model = Customer::class; // uses SoftDeletes, or has an `active` column

    protected array $importModes = [ImportMode::Create, ImportMode::Replace];

    protected ?ImportMode $defaultImportMode = ImportMode::Replace;

    protected array $matchBy = ['email'];

    // Multi-tenant: REQUIRED. The worker has no request, and an unscoped
    // Replace deactivates every tenant's customers.
    protected function query(): Builder
    {
        return Customer::query()->where('team_id', $this->context['team_id']);
    }

    public function authorizeMode(?Authenticatable $user, ImportMode $mode): bool
    {
        return $mode !== ImportMode::Replace || (bool) $user?->can('deleteAny', Customer::class);
    }
}
```

- **Matching.** `$matchBy` looks a row's values up in `query()`; a row with any
  of those cells blank matches nothing (it creates). Override `resolveRecord()`
  for anything else — `Upsert` and `Update` need one of the two, and offering
  them without either throws a `LogicException` when the dialog opens.
- **`resolveRecord()` returns null when nothing matches.** A row counts as
  matched only when it returns a **stored** record; build new records in
  `importRow()` (the default does `$this->record($data) ?? new $model`). An
  unsaved model returned from `resolveRecord()` (`firstOrNew()`) is treated as no
  match, so `Create` still creates it.
- **`$matchBy` is an instance property** (`protected array $matchBy`). An
  importer from before import modes that declared its own `static $matchBy`
  must drop `static` (PHP can't redeclare a non-static property as static) — or
  rename it.
- **How Replace deactivates.** A model using `SoftDeletes` is soft deleted;
  otherwise `$activeColumn`, or an `active` / `is_active` column the table has,
  is set to `false`. A model with neither can't offer Replace (`LogicException`).
  Matching rows bring their record back (restored, or flagged active again), so
  nothing is erased and a customer who returns keeps their history. Records are
  deactivated in batches by query — no model events; override `deactivate()` to
  do it another way.
- **Replace is safe to interrupt.** Nothing is deactivated until the last row
  has been imported: the job remembers which records were active when it began,
  and at the end deactivates those that no row matched — so the records the file
  creates are never swept, and a job that dies half way deactivates nothing.
  A row that matched a record but then failed keeps that record as it was. If
  **no** row imported (a wrong mapping, every row invalid) the list is left
  alone. The keys of the active list are held in memory for the sweep.
- **The notification** adds how many records were deactivated, and `Create` /
  `Update` rows that were turned down are in the failed-rows file with the
  reason.
- **The choice is checked on the server**: the `start` endpoint only accepts a
  mode the importer offers (422 otherwise) that `authorizeMode()` allows (403).

### Authorization

An import is a write primitive: it creates and updates records of the target
model. Every endpoint (`upload`, `preview`, `start`) therefore authorizes before
doing anything, so an importer token that reaches a lower-privileged user's page
can't be replayed into a bulk write.

By default the target model's `create` ability is required whenever it has a
policy. Narrow it, or take over entirely:

```php
class ProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    // Require a specific ability instead of `create`.
    public function ability(): ?string
    {
        return 'import';
    }

    // …or decide yourself.
    public function authorize(?Authenticatable $user): bool
    {
        return $user?->hasRole('data-team') ?? false;
    }
}
```

::: warning No policy means no check
With no policy on the model, nothing is enforced here and the host owns access —
the same convention as record actions. Add a policy or override `authorize()`.
:::

### Downloadable template

The import modal shows a **Download template** link by default — a CSV whose
header row is the importer's column **labels**, which auto-map when the filled
file is uploaded back. Opt out or rename per importer:

```php
class ProductImporter extends Importer
{
    protected bool $downloadableTemplate = false;   // hide the link
    protected ?string $templateFileName = 'products.csv'; // default: ProductImporter.csv
}
```

The file starts with a UTF-8 byte order mark, so Excel on Windows opens
accented headers as written ("Teléfono", not "TelÃ©fono") and saves them back
that way; the reader skips the mark on upload. A name an override returns
without an extension downloads with `.csv` added.

Served by `GET {prefix}/imports/template?importer={token}`
(`kinetix.imports.template`) — 404 when the importer disables it. When opening
the modal manually (without `ImportAction`), pass the filename via the
`template` prop / event detail:

```js
window.dispatchEvent(new CustomEvent('kinetix:open-importer', {
    detail: { importer: token, template: 'products.csv' },
}));
```

### Multi-tenancy: carrying the request context into the queue

The queued job runs with **no HTTP request** — `auth()->user()`, the current
team, session, etc. are all unavailable. If `importRow()` needs tenant scoping
(almost always in a multi-tenant app), override `context()`: it is called **at
dispatch time** (inside the request), serialized with the job, and restored on
the worker instance before any row is imported.

```php
use Illuminate\Http\Request;

class ProductImporter extends Importer
{
    public function context(Request $request): array
    {
        return [
            'team_id' => $request->user()?->currentTeam?->getKey(),
            'user_id' => $request->user()?->getKey(),
        ];
    }

    public function importRow(array $data): void
    {
        Product::create([
            ...$data,
            'team_id' => $this->context['team_id'],   // never "the first team in the DB"
        ]);
    }
}
```

> **Warning**: without this, a queued importer that infers the tenant (e.g.
> `Team::first()`) is a real multi-tenant leak. Keep the returned array to
> serializable scalars — it travels through the queue payload.

### Smart auto-mapping

`Importer::guessMapping($headers)` matches each column against its name, label, and `aliases()` using a normalized comparison (case, spacing, punctuation and accents don't count — `NOMBRE` ≈ `name`, `Teléfono` ≈ `telefono`). It is **collision-free**: each source header is claimed by at most one target column.

#### Translated templates

`->label(__('employee.phone'))` fixes the label in whatever language built the
column, so a template downloaded in English ("Phone") stops mapping when a
Spanish user uploads it. Give the key instead:

```php
ImportColumn::make('phone')
    ->labelKey('employee.phone')            // template: "Teléfono" / "Phone"
    ->aliases(['Celular', 'Tel. personal']);
```

The template is written in the downloading user's language, and a header
matches the label in **any** locale of `kinetix.locale.locales` (plus the
fallback locale).

#### Exact matches skip the mapping step

`Importer::isExactMatch($headers, $mapping)` reports whether the file lines up
one-for-one: **every** target column found a header, and **every** (non-blank)
header was claimed. A file filled in from the downloadable template always
satisfies this — the template's header row *is* the column labels — so the
wizard says so and takes the user **straight to review**. Nothing was guessed,
so there is nothing to confirm.

It deliberately fails when a source column goes unclaimed: that column's data
would be silently dropped, which is exactly the case the user should see. The
mapping step names those columns explicitly ("2 source columns are not mapped
and will be ignored: …").

---

## 3. Scale: what actually gets read

An import file is allowed to be enormous, so every step is bounded:

| Step | Cost | Why |
|---|---|---|
| Preview | `previewRows` rows | The reader **stops** at the limit — a 10-row preview parses 10 rows on a 1M-row file |
| Row count | One pass, no parsing | CSV newlines are counted in 1 MB blocks; a spreadsheet reports its own row count via `listWorksheetInfo()`, with no cells loaded |
| Queued import | `chunkSize()` rows in memory | `FileReader::stream()` is a generator: the job holds one chunk, never the file |
| Failed rows | One row at a time | Skipped rows are written to the downloadable CSV as they happen, not collected |

Spreadsheets (`.xls`/`.xlsx`) have no streaming reader — loading one materializes
every cell — so they are read in **windows** of `spreadsheet_chunk_size` rows,
re-opening the file per window (`RowWindowFilter`). The **first** worksheet is
the one read.

::: tip The row count is a label, not a contract
It is intentionally cheap rather than exact: a CSV field containing a literal
newline counts more than once. The number labels the dialog ("1,204,882 rows
detected") — it never drives the import, which streams the real records.
:::

### Configuration

```php
// config/kinetix.php
'imports' => [
    'max_upload_size'        => env('KINETIX_IMPORT_MAX_UPLOAD_SIZE', 102400),   // KB
    'preview'                => env('KINETIX_IMPORT_PREVIEW', true),
    'preview_rows'           => env('KINETIX_IMPORT_PREVIEW_ROWS', 10),
    'preview_columns'        => env('KINETIX_IMPORT_PREVIEW_COLUMNS', 8),        // 0 = no cap
    'layout'                 => env('KINETIX_IMPORT_LAYOUT', 'auto'),
    'fullscreen_threshold'   => env('KINETIX_IMPORT_FULLSCREEN_THRESHOLD', 12),
    'spreadsheet_chunk_size' => env('KINETIX_IMPORT_SPREADSHEET_CHUNK', 2000),
    'transaction_per_row'    => (bool) env('KINETIX_IMPORT_TRANSACTION_PER_ROW', true),
],
```

Any importer overrides the lot per class:

```php
class WideProductImporter extends Importer
{
    protected ?int $previewRows = 5;        // sample 5 rows instead of 10
    protected ?int $previewColumns = 0;     // no column cap in the preview
    protected ?string $layout = 'fullscreen'; // always take the room
    protected ?int $maxUploadSize = 512000; // 500 MB, for a very large export dump
}

class SensitiveImporter extends Importer
{
    protected ?bool $preview = false;       // map the columns, never show the cells
}
```

`max_upload_size` is enforced on the upload endpoint (from the **importer**, not
the config, when it overrides it). PHP's own `upload_max_filesize` and
`post_max_size` still cap it — raise those first.

---

## 4. Endpoints

All under the configured Kinetix route prefix (default `_kinetix`), using the `web`+`auth` middleware:

| Route | Purpose |
|---|---|
| `GET {prefix}/imports/template` | Download the importer's CSV template (404 when disabled) |
| `POST {prefix}/imports/upload` | Store the file, return preview + auto-mapping |
| `POST {prefix}/imports/preview` | Re-parse the stored file with new CSV options |
| `POST {prefix}/imports/start` | Validate required mappings and dispatch the job |

The importer class travels as an encrypted token (`Importer::token()`), and the stored file is referenced by an encrypted `fileToken` constrained to the `kinetix-imports` directory.

---

## 5. Frontend

Pass the importer token to the page and render `KinetixImporter`:

```php
// Controller
return inertia('Contacts/Import', [
    'importer' => ContactImporter::token(),
]);
```

```vue
<script setup lang="ts">
import KinetixImporter from '@/components/kinetix/KinetixImporter.vue';
defineProps<{ importer: string }>();
</script>

<template>
    <KinetixImporter :importer="importer" />
</template>
```

### The three steps

| Step | What it holds |
|---|---|
| **1 · File** | Drop zone (also a real file input — drag-and-drop is never the only way in), the chosen file with its size, the **Download template** link, and the **Reading options** — collapsed, with the current settings still stated in its summary line |
| **2 · Mapping** | One labelled select per target column, pre-selected from the auto-mapping, with already-claimed source columns disabled so one source is never reused. Searchable, filterable to "unmapped only", resettable to the suggestions, with a `18 / 24 fields mapped` counter — and it names the source columns the import would otherwise silently drop |
| **3 · Review** | A summary (file, rows, mapped fields, ignored columns), the bounded sample table, and **Start import** |

A file that lines up one-for-one **skips step 2** and lands on review directly.
**Start import** stays disabled until every required column is mapped, and the
mapping step says how many are still missing.

<Screenshot name="importer-options" alt="The reading options expanded: delimiter, text enclosure and omit-lines on one aligned row, with the header-row checkbox on its own line" />

<Screenshot name="importer-mapping" alt="The mapping step: a labelled select per target column, a progress counter, and a note naming the source column that will be ignored" />

The reading options are a **`<KinetixCollapsible>`** primitive (`open` /
`defaultOpen` / `title` / `summary` / `bare` props, `#trigger` slot) — a shadcn
Collapsible built on Reka UI, animating its real height, reusable anywhere you
want a disclosure and not only here. Its field grid measures **its own** width
rather than the viewport's, which is the point: this form lives in a dialog
whose width does not follow the screen, so viewport breakpoints squeezed it into
columns the labels could not fit.

Why three steps rather than one panel: a single scrolling panel had to hold the
options, one select per column and a full-width preview at once, so a file with
twenty or more columns grew the dialog past the viewport and stranded its own
actions. Each step is bounded now, and the file's width only affects the step
actually showing it.

The pieces live in `components/Importer/` (`ImporterSteps`, `ImporterDropzone`,
`ImporterOptions`, `ImporterMapping`, `ImporterPreview`) with the state machine
in `composables/useKinetixImporter.ts`, so the wizard's steps stay
presentational.

### Where it renders: `surface`

`KinetixImporter` never assumes it owns the page, because what should scroll
depends on where it sits:

| `surface` | Who scrolls |
|---|---|
| `inline` (default) | The page. Use it for a wizard placed on a page of its own |
| `modal` | The wizard's own bounded scroller, capped so the dialog stays put |
| `fullscreen` | The wizard's scroller, filling the panel |
| `sheet` | Nobody new — `KinetixSheet` already scrolls its body |

`KinetixImportModal` sets this for you (below). Set it yourself only when you
place the wizard in a shell of your own.

### Quickest: the prebuilt `ImportAction`

`ImportAction::make()->importer(...)` opens the import preview in a dialog automatically — just mount the global `<KinetixImportModal />` once in your layout:

```php
use Happones\Kinetix\Actions\ImportAction;

$table->headerActions([
    ImportAction::make()->importer(ContactImporter::class),
]);
```

```vue
<!-- once, in your app layout -->
<KinetixImportModal />
```

Clicking the action fires `kinetix:open-importer` (with the importer as a signed token); `KinetixImportModal` catches it and renders `KinetixImporter` in a shadcn dialog. The modal itself is a light shell: it opens at once with a loading skeleton (`aria-busy`) and the importer's code downloads on that first import, so pages that never import don't pay for it. Add the [`vite:preloadError` handler](/performance#stale-chunks-after-a-deploy) so a tab opened before a deploy recovers. `ImportAction` is a normal `Action` (`->label()`/`->icon()`/`->authorize()`…). Give each a unique name when you have several: `ImportAction::make('importBrands')->importer(BrandImporter::class)`.

The event carries the importer's resolved `settings`, so the dialog can present
itself correctly before a file even exists.

### The dialog sizes itself to the file

One size does not fit every file: a three-column CSV is a dialog, a
twenty-four-column one needs the room. With the default `layout: 'auto'`, the
dialog **promotes itself to a full-screen modal** once the parsed file exceeds
`fullscreenThreshold` columns (12 by default).

It is the *same* `KinetixModal`, only bigger — the wizard is resized, never
remounted, so a mapping the user already adjusted survives the change.

| `layout` | Behaviour |
|---|---|
| `'auto'` (default) | Modal, promoting itself to full screen past the column threshold |
| `'modal'` | Always the normal dialog |
| `'fullscreen'` | Always full screen |
| `'sheet'` | An edge panel (`KinetixSheet`), decided **up front** |

::: tip Why `'sheet'` never escalates automatically
Swapping the modal for a sheet mid-flow means unmounting the wizard, which would
discard the file and the mapping the user already fixed. A sheet is therefore an
explicit per-importer choice, and the automatic escalation stays within one
component.
:::

```php
class WideProductImporter extends Importer
{
    protected ?string $layout = 'fullscreen';    // or 'sheet' / 'modal'
    protected ?int $fullscreenThreshold = 8;     // escalate sooner under 'auto'
}
```

### The sample table

Bounded on both axes, and both bounds are yours to set:

- **Rows** — `previewRows` (10). This is the *reader's* ceiling too, so it is
  literally how much of the file is parsed.
- **Columns** — `previewColumns` (8). The rest fold behind a
  *"Show N more columns"* toggle rather than turning the dialog into a
  horizontal scroll. `0` shows them all. The table scrolls inside its own
  container, so the dialog never scrolls sideways.
- **Off entirely** — `protected ?bool $preview = false`. The mapping still works
  (it only needs the headers); no cell values are shown or even parsed.

### Recipe (manual): open the importer from a table toolbar action

If you prefer to place the importer yourself (inline section, custom modal), use a plain action that fires a browser event and show `KinetixImporter` when the page hears it.

**1. Toolbar action** (on the table) dispatches an event instead of navigating:

```php
use Happones\Kinetix\Actions\Action;

$table->toolbarActions([
    Action::make('import')->label('Import')->icon('upload')->dispatch('open-importer'),
]);
```

**2. Pass the importer token** to the same page that renders the table:

```php
return inertia('Contacts/Index', [
    'table'    => ContactResource::table(Table::make(Contact::query()))->toArray(),
    'importer' => ContactImporter::token(),
]);
```

**3. The page** listens for `kinetix:open-importer` and shows the importer in a dialog. Use `KinetixModal` — it owns the focus trap, `Escape`, and the bounded panel — and tell the wizard which surface it is in, so it brings its own bounded scroller:

```vue
<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import KinetixTable from '@/components/kinetix/KinetixTable.vue';
import KinetixImporter from '@/components/kinetix/KinetixImporter.vue';
import KinetixModal from '@/components/kinetix/primitives/KinetixModal.vue';

defineProps<{ table: any; importer: string }>();

const showImporter = ref(false);
const columns = ref(0);

const open = () => {
    columns.value = 0;
    showImporter.value = true;
};

onMounted(() => window.addEventListener('kinetix:open-importer', open));
onBeforeUnmount(() => window.removeEventListener('kinetix:open-importer', open));

// The same escalation `KinetixImportModal` does for you.
const fullscreen = computed(() => columns.value > 12);
</script>

<template>
  <KinetixTable :table="table" />

  <KinetixModal
    :open="showImporter"
    title="Import contacts"
    :max-width="fullscreen ? 'sm:max-w-[95vw]' : 'sm:max-w-3xl'"
    :fullscreen="fullscreen"
    @update:open="showImporter = $event"
  >
    <KinetixImporter
      :importer="importer"
      :surface="fullscreen ? 'fullscreen' : 'modal'"
      @update:columns="columns = $event"
      @started="showImporter = false"
      @cancel="showImporter = false"
    />
  </KinetixModal>
</template>
```

Emits worth wiring: `update:columns` (the parsed file's source-column count — what the escalation reads), `started` (the import was queued), `cancel` (the user backed out of step 1).

The import itself is queued; the user gets a completion **notification** when it finishes. Reload the table afterwards with `router.reload({ only: ['table'] })` (e.g. on a notification action or a manual refresh).

---

## 6. The Queued Job

`ImportProcessor` **streams** the file (`FileReader::stream()` is a generator, so the job holds one chunk of rows, never the file), maps each row by the chosen header indices, prepares and validates it (see [Validating rows](#validating-rows)), calls `importRow()` per row — each in its own savepoint inside chunked transactions — deletes the temp file, and finishes by sending a Kinetix notification:

- `Import complete` — `:imported imported, :failed skipped` (status `success`, or `warning` if any rows were skipped). A row that fails validation, is rejected, or throws anywhere on its way in is **skipped, never fatal** — the first 10 failures are listed in the notification body with their row number and every reason.
- When any rows failed, the notification also carries a **Download failed rows** action: a CSV of **every** failed source row (row number, the original cells — `sensitive()` ones blanked — and the reason), behind the same signed, user-bound, expiring download token exports use. Rows are written to it **as they fail**, so a wholly mismatched million-row file doesn't hold a million rows in worker memory on the way there.
- Sent via `broadcast()` when Echo is configured, otherwise persisted with `sendToDatabase()`.

Customize the dispatch by overriding `queue()` and `chunkSize()`, the whole per-row behaviour via `importRow()` / `resolveRecord()`, and every notification message via the `get*Notification*` hooks (see [Notifications](#_8-notifications-lifecycle-custom-messages)).

---

## 7. Export

A queued `Exporter` streams records (CSV) or builds a workbook (Excel) to storage, then sends the user a **download notification** carrying a signed, time-unguessable download link.

> **Storage disk.** Exports and the temporary import file both use `kinetix.filesystem.private_disk` (default `local`), **not** the public `kinetix.filesystem.disk` that serves uploads and image columns. Generated artifacts must not be reachable by URL: on a public disk they sit at a guessable `/storage/…` path with no authentication, which turns the token-guarded download route into a side door. Because CSV/XLSX read & write need a real local path, cloud disks are bridged automatically: exports write to a temp file then upload to the disk, and imports stream the file to a temp path for parsing (handled by `Happones\Kinetix\Support\KinetixDisk`). The signed download token carries the disk it was written to.

```mermaid
graph LR
    A[exporter->export($user)] --> J[ExportProcessor Job]
    J -->|query->chunk| W[FileWriter csv/xlsx/xls]
    W --> F[(storage/kinetix-exports)]
    J -->|on finish| N[Notification + Download action]
    N -->|signed token| D[GET exports/download]
    D --> F
```

### Defining an Exporter

```php
namespace App\Kinetix\Exporters;

use App\Models\Contact;
use Happones\Kinetix\Exports\Exporter;
use Happones\Kinetix\Exports\ExportColumn;

class ContactExporter extends Exporter
{
    protected static ?string $model = Contact::class;

    public function format(): string
    {
        return 'xlsx'; // 'csv' (default), 'xlsx', 'xls' or 'pdf'
    }

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('name')->label('Full Name'),
            ExportColumn::make('email'),
            ExportColumn::make('created_at')->label('Registered')->date('dd/mm/yyyy'),
        ];
    }

    // Optional: scope/filter what gets exported.
    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        return Contact::query()->where('is_active', true);
    }
}
```

### Dispatching

```php
// Anywhere (controller, table toolbar action target, command):
(new ContactExporter())->export($request->user());
```

The export runs on the queue. When finished, the recipient gets a Kinetix notification (**Export ready**) with a **Download** action button. The link opens in a new tab and streams the file as an attachment.

### PDF exports

Return `'pdf'` from `format()` to produce a printable PDF (a landscape A4 table
of the exported rows, the first row as the header). PDF rendering uses the
optional **`dompdf/dompdf`** package — install it once:

```bash
composer require dompdf/dompdf
```

```php
public function format(): string
{
    return 'pdf';
}
```

If dompdf isn't installed, a PDF export fails fast with an install hint. `csv`,
`xlsx` and `xls` need nothing extra.

### Typed cells: dates, numbers and text

By default a cell is whatever its value looks like, and the spreadsheet guesses:
a date can only leave as text (which a spreadsheet re-reads by the machine's
locale — `12/04/2001` is April 12th or December 4th), and a key like `06700` may
come back as the number `6700`. Say what a column is:

```php
public static function getColumns(): array
{
    return [
        ExportColumn::make('birthday')->date('dd/mm/yyyy'),   // a real date, shown with that format
        ExportColumn::make('hired_at')->date(),               // yyyy-mm-dd
        ExportColumn::make('imss_number')->text(),            // always text: leading zeros stay
        ExportColumn::make('daily_salary')->numeric('0.00'),  // a number, two decimals
        ExportColumn::make('vacation_days')->numeric(),       // a number, no format
    ];
}
```

| Format | What a typed cell becomes |
|---|---|
| `xlsx`, `xls` | A real date / number / text cell, with the column's number format |
| `csv`, `pdf` | The text that format shows (`12/04/2001`, `512.50`); `text()` changes nothing |

- `date()` takes a DateTimeInterface (what a `date`/`datetime` cast gives) or a
  parseable string — use ISO 8601 for strings, since `12/04/2001` is ambiguous.
  The format is a spreadsheet number format (`dd/mm/yyyy`, `m/d/yyyy`,
  `yyyy-mm-dd hh:mm`), not a PHP one.
- `timezone(string|Closure|null $timezone)` writes date-times in a zone: a name,
  or a closure given the record that returns one. Carbon values and strings
  stored in `app.timezone` are converted before `formatStateUsing()` sees them;
  a `date` cast or a `Y-m-d` string is never shifted, and an unknown zone
  converts nothing. An export runs in a queued job with no request, so the
  display timezone is not applied by itself: derive the team's zone from the
  record.

  ```php
  ExportColumn::make('received_at')
      ->timezone(fn (Order $record): ?string => DisplayTimezone::forTeam($record->team_id))
      ->date('yyyy-mm-dd hh:mm');
  ```

- A value that can't be its type (`'n/a'` in a numeric column, the summary row's
  `Sum: 10`) is written as it is, never dropped.
- The header row is never typed.
- `xls` (Excel 97–2003) is for systems that still import only that format; prefer
  `xlsx` otherwise. Both build the sheet in memory, so keep very large exports on
  `csv`.

### Quickest: the prebuilt `ExportAction`

No route or controller needed — `ExportAction::make()->exporter(...)` posts to a built-in endpoint (`kinetix.exports.start`) that dispatches the queued export and notifies the user. Drop it in the toolbar (exports the exporter's query) and/or as a bulk action (exports the selected rows — their ids are sent automatically):

```php
use Happones\Kinetix\Actions\ExportAction;

$table
    ->headerActions([                                  // toolbarActions() alias
        ExportAction::make()->exporter(ContactExporter::class),  // export all
    ])
    ->bulkActions([
        ExportAction::make()->exporter(ContactExporter::class),  // export selected
    ]);
```

**Bulk exports are scoped to the selected rows automatically** — `Exporter::resolveExportQuery()` narrows your `query()` to the selected `ids` (`whereKey`). You do **not** need to read `parameter('ids')` in `query()`; selecting 2 rows exports exactly those 2, and the toolbar/header copy (no selection) exports the whole `query()`. Override `query()` only to add your own base filters:

```php
public function query(): \Illuminate\Database\Eloquent\Builder
{
    return Contact::query()->where('active', true); // bulk ids are still applied on top
}
```

`ExportAction` is a normal `Action`, so `->label()`, `->icon()`, `->color()`, `->authorize()`, `->visible()` all apply. The exporter travels as a signed token; the built-in endpoint validates it and dispatches `(new Exporter())->export($request->user(), ['ids' => …])`.

> Note: the toolbar `ExportAction` exports the **exporter's `query()`**, not the table's *current* on-screen filters (those live only in the browser's query string). Scope what's exported in the exporter's `query()` / via parameters. The manual recipe below shows full control when you need it (e.g. a custom route reading filter values).

**Inside a relation manager** the same action is automatically **scoped to the
parent's relationship** — the export intersects your `query()` with the
relation's keys, so it ships only the parent's related records. See
[Relation Managers → Relation-scoped export](/relation-managers#relation-scoped-export).

#### The relation scope is sealed {#relation-scoped-exports}

The scope names a parent record and a relation method, so the export only
honours one the server sealed. The export endpoint checks the relation
manager's descriptor, then hands the job a `RelationScope` seal (encrypted,
made for that one exporter class) in the `relation` parameter.
`resolveExportQuery()` opens it, resolves the relation and requires its
related model to be the exporter's model. A plain array, a forged value,
another exporter's seal or any other encrypted payload exports **zero rows**.

To narrow an export by a relation from your own code, seal it the same way:

```php
use Happones\Kinetix\Exports\RelationScope;

(new TaskExporter)->export($user, [
    'relation' => RelationScope::seal($project, 'tasks', TaskExporter::class),
]);
```

Only a real relation method resolves, and nothing else is ever called: the
method must be public, non-static and take no required argument; it must not
be a framework method (`delete`, `save`, `forceDelete`, `restore`… are
refused, even when your model overrides them); a declared return type must be
a `Relation` (otherwise it is refused without being called); an untyped method
is called and must return one. Exports queued before 0.274 with a relation
scope export nothing; start them again.

Relations that come from a **framework trait** are framework methods too, so
they don't resolve: `Notifiable::notifications()`, `readNotifications()`,
`unreadNotifications()`, `DatabaseNotification::notifiable()` and the like. A
relation-scoped export over one, or an export column that reads through one
(`notifications.data`), finds no relation. Declare your own method on the
model and use that name:

```php
public function alerts(): MorphMany
{
    return $this->morphMany(DatabaseNotification::class, 'notifiable');
}
```

### Recipe (manual): export from a table — toolbar (all) + bulk (selected)

When you need full control (custom route, applying the table's filters, extra options), wire it yourself: one **Export** button in the table toolbar that exports the whole table, and the **same** action as a bulk action that exports only the selected rows. The bulk invocation sends the selected `ids`; the exporter scopes its query to them.

**1. Scope the exporter by the selected ids** (no-op when none are passed):

```php
class ContactExporter extends Exporter
{
    protected static ?string $model = Contact::class;

    public static function getColumns(): array
    {
        return [ExportColumn::make('name'), ExportColumn::make('email')];
    }

    public function query(): \Illuminate\Database\Eloquent\Builder
    {
        return Contact::query()
            // Selected-rows export: only the ids the bulk action sent.
            ->when($this->parameter('ids'), fn ($q, $ids) => $q->whereKey($ids));
    }
}
```

**2. The export route** reads the (optional) ids and passes them to the exporter:

```php
Route::post('/contacts/export', function (Request $request) {
    (new ContactExporter())->export(
        $request->user(),                       // notification recipient
        ['ids' => $request->input('ids', [])],  // empty = whole table
    );

    return back(); // the file arrives via the "Export ready" notification
})->name('contacts.export');
```

**3. Wire the same action into the toolbar and bulk slots:**

```php
use Happones\Kinetix\Actions\Action;

$export = Action::make('export')
    ->label('Export')
    ->icon('download')
    ->inertiaVisit(route('contacts.export'), ['method' => 'post', 'preserveScroll' => true]);

$table
    ->toolbarActions([$export])  // exports the whole filtered table
    ->bulkActions([$export]);    // exports only the checked rows (sends `ids`)
```

How the `ids` travel: a **bulk** action automatically merges the selected ids into the request (`inertiaVisit` → `$request->input('ids')`; `dispatch` → `e.detail.ids`). The **toolbar/footer** copy sends none, so `parameter('ids')` is empty and the whole `query()` exports. Put `$export` in `footerActions([$export])` too if you want an "Export" at the bottom of the table.

> The `->export($recipient, $parameters)` parameters travel through the queued job (they must be serializable — ids, filter values, etc.) and are read inside `query()` via `$this->parameter('key')`.

### `Exporter` / `ExportColumn` API

| `Exporter` method | Description |
|---|---|
| `getColumns(): array` | The exported columns (required) |
| `protected static $model` / `query()` | Source records (override `query()` to filter) |
| `format(): string` | `'csv'` (default), `'xlsx'`, `'xls'` or `'pdf'` |
| `cellTypes(): array` | Each column's cell type and number format (from `date()` / `numeric()` / `text()`) |
| `fileName(): string` | Download file name without extension |
| `chunkSize(): int` | Records per query chunk (default `1000`) |
| `with(): array` | Extra eager loads (the columns' relations load automatically — see [Relation columns](#relation-columns)) |
| `eagerLoads(): array` | The relations loaded per chunk: the columns' paths + `with()` |
| `eachChunk(Closure)` | Iterate the exported records chunk by chunk, relations loaded (what the job, reports and the reports center run) |
| `queue(): ?string` | Queue the job runs on |
| `export(?Model $recipient, array $parameters = []): void` | Dispatch the queued export + notify the recipient. `$parameters` (e.g. `['ids' => [...]]`) reach the exporter inside the job |
| `parameter(string $key, $default = null)` | Read a runtime parameter inside `query()` (e.g. the selected `ids`) |
| `withParameters(array): static` | Set parameters on an instance (used by the job; `export()` is the usual entry point) |
| `getStartedNotificationBody(): string` | Toast shown when the export is queued (see [Notifications](#_8-notifications-lifecycle-custom-messages)) |
| `getCompletedNotificationTitle/Body(int $exported, int $failed): string` | Completion notification title/body |
| `getFailedNotificationTitle/Body(): string` | Whole-job failure notification title/body |

| `ExportColumn` method | Description |
|---|---|
| `::make(string $name)` | Source attribute — dot notation reads relations (`category.name`, `product.category.slug`) and JSON (`meta.color`); enum friendly |
| `->label(string)` | Column heading |
| `->formatStateUsing(Closure)` | Transform the value (`fn ($value, $record)`) |
| `->separator(string)` | Joins the values of a to-many path (default `', '`) |
| `->distinct(bool = true)` | List each value of a to-many path once |
| `->date(string $format = 'yyyy-mm-dd')` | A real date cell with that spreadsheet number format (see [Typed cells](#typed-cells-dates-numbers-and-text)) |
| `->numeric(?string $format = null)` | A number cell, optionally formatted (`0.00`, `#,##0`) |
| `->text()` | A text cell: leading zeros and long digit strings stay as written |

### Relation columns

A column's dot-notation name walks relations of any depth and kind:

```php
public static function getColumns(): array
{
    return [
        ExportColumn::make('sku'),
        ExportColumn::make('category.name')->label('Category'),           // BelongsTo
        ExportColumn::make('product.category.slug'),                      // nested
        ExportColumn::make('tags.name')->label('Tags'),                   // to-many → "Oferta, Nuevo"
        ExportColumn::make('items.product.category.name')->distinct(),    // through a HasMany, each once
        ExportColumn::make('meta.color'),                                 // a JSON column, not a relation
    ];
}
```

- **Eager loaded per chunk.** The exporter reads the relation paths out of the
  column names (`product.category.slug` → `product.category`) and loads them with
  each chunk: one query per relation level per chunk, never one per record. Nothing
  is lazy-loaded, so an app running `Model::preventLazyLoading()` exports fine.
- **To-many paths** (a HasMany / BelongsToMany anywhere in the path) join every
  value with `->separator()`; `->distinct()` drops repeats. A missing link (a
  product without a category) leaves the cell empty.
- **Paging.** Without an explicit order the export pages **by key** (`where id >
  ?`), so each chunk costs the same at row 10 or row 10,000,000; with an
  `orderBy()` in `query()` that order is kept (offset paging).
- **More than the columns read?** A `formatStateUsing()` closure that reads
  another relation adds it to `with()`, which can also constrain a load:

```php
public function with(): array
{
    return ['customer.address', 'items' => fn ($query) => $query->select('id', 'order_id', 'sku')];
}
```

Only methods that pass the same relation check as a sealed relation scope
([above](#relation-scoped-exports)) count as relations: public, no required argument, not a framework
method, and a `Relation` return. Anything else in a path (an accessor, a JSON
key) is read as a value, and no other method is called.

### Authorization

`Exporter::ability()` / `Exporter::authorize()` mirror the importer API and are
enforced by the export-start endpoint, defaulting to the model's `viewAny`
ability when it has a policy.

Scope the data in `query()`: a bulk export's selected `ids` are applied **on top
of** that query, so they can only ever narrow what it already allows — but a
default `query()` is unscoped.

```php
class InvoiceExporter extends Exporter
{
    protected static ?string $model = Invoice::class;

    public function query(): Builder
    {
        return Invoice::where('team_id', auth()->user()->currentTeam->getKey());
    }
}
```

### Download endpoint & security

`GET {prefix}/exports/download?token=…` (named `kinetix.exports.download`) streams the file. The token is an encrypted payload of the stored path + download name, constrained to the `kinetix-exports` directory, **bound to the user it was minted for** and expiring after `kinetix.exports.download_ttl` minutes (default 24h) — so a link that leaks out of a mailbox or a proxy log is not a standing grant. The route also sits behind the configured `web`+`auth` middleware.

> **Teams.** The export endpoints (`exports/start` and `exports/download`) are
> the one Kinetix group registered **without** the `{current_team}` prefix:
> both URLs are built server-side and token-signed, and the download link is
> generated inside a queued job, which has no team route context. Team scoping
> of the exported **data** belongs in the exporter's own `query()`, fed by the
> same `context()` hook importers have — below.

### Multi-tenancy: scoping an export to the team it was started from

An export runs on the worker, where there is no request and no current team.
Override `context()` — called when the export is started, inside the request —
and read it back in `query()`:

```php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductExporter extends Exporter
{
    public function context(Request $request): array
    {
        return ['team_id' => $request->user()?->currentTeam?->getKey()];
    }

    public function query(): Builder
    {
        return Product::query()->where('team_id', $this->context['team_id'] ?? null);
    }
}
```

> **Warning**: an unscoped `query()` exports every tenant's rows. The context
> travels in the queue payload — keep it to serializable scalars.

### Export history (opt-in)

By default an export leaves nothing behind but its notification: once the
download link expires, the user can't get the file back, a failed export can't
be retried, and nothing lists the exports still running. Turn the history on
to record one row per export:

```dotenv
KINETIX_EXPORT_HISTORY=true
```

```bash
php artisan vendor:publish --tag=kinetix-exports-migrations
php artisan migrate
```

| Config (`kinetix.exports.…`) | Default | |
|---|---|---|
| `history.enabled` | `false` (`KINETIX_EXPORT_HISTORY`) | Record each export as an `ExportRun` (table `kinetix_export_runs`). |
| `history.retention_days` | `7` | How long a finished export and its file are kept. |

Then mount the history wherever it fits (a "Downloads" page, a tab):

```vue
<script setup lang="ts">
import KinetixExportRunsTable from '@/components/kinetix/KinetixExportRunsTable.vue';
</script>

<template>
    <KinetixExportRunsTable :poll="5000" />
</template>
```

| Prop | Default | |
|---|---|---|
| `poll` | `5000` | Milliseconds between polls while an export is queued or running (at most once a minute otherwise); `0` turns polling off. |

It lists the export, its status, the rows written and skipped, the format and
when it started, with **Download**, **Cancel** (queued or running) and
**Retry** (failed or cancelled). An `ExportAction` on the same page refreshes
it at once (`kinetix:export-runs-changed`). The composable behind it is
`useKinetixExportRuns({ poll })`.

With the history on:

- The completion notification links to the run
  (`GET {prefix}/export-runs/{run}/download`, named `kinetix.export-runs.download`)
  instead of a token that expires after `download_ttl`: the link works for as
  long as the file is kept (`retention_days`).
- A cancel stops the job at its next chunk; nothing is written or notified.
- A failed run stores only the exception's class, never its message (it can
  hold row data or SQL).
- The export's name in the list is `Exporter::exportLabel()`, the model's
  plural by default (`Products`). Override it for a clearer one:

```php
public function exportLabel(): string
{
    return __('Price list');
}
```

**Who sees what.** An export file holds the rows the user who started it could
see, so a run belongs to that user:

| | Launcher | Holder of `viewAnyKinetixExportRuns` | Other members |
|---|---|---|---|
| List | ✓ | ✓ (the whole team) | — |
| Download | ✓ | ✓ | 404 |
| Cancel | ✓ | ✓ | 404 |
| Retry | ✓ | 403 (it would export as them) | 404 |

`viewAnyKinetixExportRuns` is a gate that answers `false` until the app
defines it:

```php
Gate::define('viewAnyKinetixExportRuns', fn ($user) => $user->hasRole('admin'));
```

Download and retry ask the exporter's own `authorize()` again, so a user who
lost access to the export since can't fetch or rerun it. Retry also re-checks
the `view` policy of a relation manager's parent record.

**Teams.** Each run stores the team it was started in
(`KinetixTeams::keyFor('exports')`, so `kinetix.exports.teams` can turn it
off for this module). The list, cancel and retry endpoints sit under
`{current_team}` and only reach that team's runs. The download link has no team
segment (the queued job builds it), so the run is found by id and held to its
own team: the user must still be a member, and `authorize()` and the gate are
asked inside that team. With teams off, a user sees only their own runs.

### Cleaning up export files

Exports, an import's failed rows and personal-data exports are written to
`kinetix-exports/` on the private disk and opened through links that expire
after `download_ttl` minutes. `kinetix:exports:prune` deletes:

- loose files in `kinetix-exports/` older than `download_ttl`, which no link can
  open any more, unless an export history run still keeps them;
- completed history runs past their expiry, with their file;
- failed and cancelled history runs older than `retention_days` (`--days=` overrides it).

With `download_ttl` set to `null` links never expire, so no loose file is
deleted. Kinetix schedules the command daily (see
[Scheduled maintenance](/scheduling)); it runs as long as the app runs
`schedule:run`. Set `kinetix.exports.auto_prune` to `false`
(`KINETIX_EXPORTS_AUTO_PRUNE`) to schedule it yourself, or not at all.

---

## 8. Notifications: lifecycle & custom messages

Wiring an `ExportAction` / `ImportAction` to a class is all it takes — the full
notification lifecycle is automatic:

| Moment | Delivery | Default message |
|---|---|---|
| **Queued** | Local toast, immediately | "Export/Import queued. You will be notified when it finishes." |
| **Completed** | Database notification (bell) — broadcast in real time when Echo is configured | "Export ready" + **Download** action / "Import complete — :imported imported, :failed skipped" |
| **Completed with skipped rows** | Same, status `warning` | Export: ":count rows could not be exported and were skipped." Import: the first 10 failing rows with row number + reason, plus a **Download failed rows** action — a CSV of every failed row (number, original cells, reason) behind a signed, user-bound, expiring link |
| **Job failed** (all retries exhausted) | Database notification, status `danger` | "Export/Import failed. Please try again." |

Rows are **skipped, never fatal**: a record whose `mapRecord()` throws (export)
or a row that fails validation / whose `importRow()` throws (import) is counted
and reported, and the rest of the file still goes through.

### Customizing every message

Override the notification hooks on the exporter/importer — no other wiring:

```php
class ContactExporter extends Exporter
{
    // Toast shown the moment the action queues the export.
    public function getStartedNotificationBody(): string
    {
        return 'Generating your contacts file…';
    }

    public function getCompletedNotificationTitle(int $exported, int $failed): string
    {
        return "Contacts export ready ({$exported} rows)";
    }

    public function getCompletedNotificationBody(int $exported, int $failed): string
    {
        return $failed > 0
            ? "{$failed} contacts could not be exported."
            : 'Your file is ready to download.';
    }

    public function getFailedNotificationTitle(): string { /* … */ }
    public function getFailedNotificationBody(): string { /* … */ }
}
```

`Importer` exposes the same five hooks (`$imported`/`$failed` instead of
`$exported`/`$failed`). The import job appends the per-row failure detail after
your `getCompletedNotificationBody()` line automatically.

::: warning Completion notifications need the bell
The queued toast is client-side and always works, but the **completion** and
**failure** notifications are database notifications sent from the queue
worker. For the user to see them you need:

1. `KINETIX_DATABASE_NOTIFICATIONS=true` (renders them in the
   `<KinetixNotifications />` bell — mount it in your layout, see
   [Notifications](notifications.md)), Laravel's `notifications` table
   (`php artisan make:notifications-table`), and a running queue worker.
2. Optionally `KINETIX_NOTIFICATIONS_BROADCAST=true` + Echo/Reverb so they
   arrive as a **live toast + sound** without a page visit — otherwise they
   appear in the bell on the next navigation.

With both flags off, completion notifications are persisted but never surfaced.
:::

## Rate limit

`exports.start_throttle` limits starting an export per user, as `"attempts,minutes"` (default
`'10,1'`); `false` turns it off. Over the limit the endpoint answers
`429` with `{"message": "<translated>", "code": "throttled", "retry_after": N}`
and the `Retry-After` header. The limit is read on every request, so it
also applies to cached routes.

## Exports run in the team they were started from

The export endpoint is not team-prefixed, so the exporter token carries the
team the export button was rendered in. Starting an export binds the
request to that team: the user's membership in it is checked (a team they
left answers `403`), `authorize()` and the relation scope are judged in it
(spatie's team id is pinned for the check and restored after), and the
notification team and `context()` are captured from it. A token minted
with no team context uses the user's stored team, as before.

Read the team in `context()` through `KinetixTeams::currentTeamKey($request)`,
never through `$request->user()->currentTeam`:

```php
public function context(Request $request): array
{
    return ['team_id' => KinetixTeams::currentTeamKey($request)];
}
```
