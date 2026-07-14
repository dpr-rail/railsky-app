# Filament 4 - Wichtige Unterschiede und Standards

## ❌ HÄUFIGE FEHLER DIE VERMIEDEN WERDEN MÜSSEN

### 1. Navigation Icons
```php
// ❌ FALSCH - Property verwenden
protected static ?string $navigationIcon = 'heroicon-o-shield-check';
protected static ?string $navigationGroup = 'Personnel Management';

// ✅ RICHTIG - Methoden verwenden
use Filament\Support\Icons\Heroicon;
use BackedEnum;

protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;
// ODER besser als Methode:
public static function getNavigationIcon(): string|BackedEnum|null
{
    return Heroicon::OutlinedShieldCheck;
}

public static function getNavigationGroup(): ?string
{
    return __('railsky.navigation.personnel_management');
}
```

### 2. View Property
```php
// ❌ FALSCH - static
protected static string $view = 'filament.admin.pages.my-page';

// ✅ RICHTIG - non-static
protected string $view = 'filament.admin.pages.my-page';
```

### 3. Forms in Pages - SCHEMA statt FORM
```php
// ❌ FALSCH - Form verwenden
use Filament\Forms\Form;
use Filament\Forms\Components\Section;  // FALSCH!

public function form(Form $form): Form
{
    return $form->schema([...]);
}

// ✅ RICHTIG - Schema verwenden mit korrekten Component-Imports
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;     // ✅ Layout-Komponenten
use Filament\Forms\Components\Select;        // ✅ Input-Komponenten
use Filament\Forms\Components\Toggle;        // ✅ Input-Komponenten
use Filament\Forms\Components\CheckboxList;  // ✅ Input-Komponenten
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;

class MyPage extends Page implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Title')
                ->schema([
                    Select::make('field'),
                    Toggle::make('active'),
                ]),
        ]);
    }

    public function mount(): void
    {
        $this->form->fill([
            'field1' => 'default_value',
        ]);
    }
}
```

### 4. Actions Import (SEHR WICHTIG!)
```php
// ❌ FALSCH - Vollständige Namespaces oder individuelle Imports
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;      // EXISTIERT NICHT IN FILAMENT 4!
use Filament\Tables\Actions\BulkAction;  // EXISTIERT NICHT IN FILAMENT 4!
\Filament\Tables\Actions\ViewAction::make()
Tables\Actions\Action::make()            // FALSCH!

// ✅ RICHTIG - Nur Actions-Namespace importieren
use Filament\Actions;

// In table()->actions([...]):
Actions\Action::make('custom_action')    // Für eigene Actions
Actions\ViewAction::make()               // Für Standard-Actions
Actions\EditAction::make()
Actions\DeleteAction::make()

// In table()->bulkActions([...]):
Actions\BulkActionGroup::make([
    Actions\BulkAction::make('custom_bulk')  // Für eigene Bulk Actions
    Actions\DeleteBulkAction::make(),
])
```

**MERKE**: `Filament\Tables\Actions\Action` und `Filament\Tables\Actions\BulkAction` existieren NICHT in Filament 4!
Alle Actions kommen aus `Filament\Actions`.

### 5. Table Columns & Filters
```php
// ✅ RICHTIG
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;

public static function table(Table $table): Table
{
    return $table
        ->columns([
            TextColumn::make('name'),
            IconColumn::make('is_active')->boolean(),
        ])
        ->filters([
            SelectFilter::make('status'),
        ])
        ->recordActions([
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ])
        ->bulkActions([
            Actions\BulkActionGroup::make([
                Actions\DeleteBulkAction::make(),
            ]),
        ]);
}
```

### 6. Form Components in Resources
```php
// ✅ RICHTIG - Resource Form
use Filament\Schemas\Schema;

public static function form(Schema $schema): Schema
{
    return $schema
        ->components([
            Section::make('Details')
                ->schema([
                    Select::make('field1'),
                    Toggle::make('field2'),
                ]),
        ]);
}
```

### 7. Page with Form Actions
```php
// ✅ RICHTIG
class MyPage extends Page implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    public function form(Schema $schema): Schema
    {
        return $schema->components([...]);
    }

    public function mount(): void
    {
        $this->form->fill(['field' => 'value']);
    }

    public function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Save')
                ->action('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        // Process $data
    }
}
```

### 8. Blade Views für Pages mit Forms
```blade
<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex gap-3">
            @foreach ($this->getFormActions() as $action)
                {{ $action }}
            @endforeach
        </div>
    </form>
</x-filament-panels::page>
```

## CHECKLISTE FÜR NEUE FILAMENT 4 KOMPONENTEN

### Resource
- [ ] `use Filament\Schemas\Schema;` statt `Form`
- [ ] `form(Schema $schema): Schema` mit `->components([...])`
- [ ] `use Filament\Actions;` für Table Actions
- [ ] Navigation Icon als Methode mit Heroicon-Enum
- [ ] Navigation Group als Methode mit Translation

### Page mit Form
- [ ] `implements HasForms`
- [ ] `use InteractsWithForms;`
- [ ] `public ?array $data = [];`
- [ ] `public function form(Schema $schema): Schema`
- [ ] `mount()` mit `$this->form->fill()`
- [ ] `getFormActions()` für Buttons
- [ ] Action-Methoden mit `$this->form->getState()`
- [ ] View-Property ist **nicht static**

### Page ohne Form
- [ ] Navigation Icon als Methode
- [ ] Navigation Group als Methode
- [ ] View-Property ist **nicht static**

## DEBUGGING TIPPS

### Error: "Property [$form] not found"
→ Vergessen: `implements HasForms` und `use InteractsWithForms`

### Error: "Type must be Schema, Form given"
→ Type-Hint von `Form` zu `Schema` ändern

### Error: "Class Section not found" / "Class Select not found" / "Class Grid not found"
→ **WICHTIG**:
- **Layout-Komponenten** (Section, Grid, Tabs, Wizard, Split, Fieldset, etc.): `Filament\Schemas\Components\*`
- **Input-Komponenten** (Select, Toggle, TextInput, DatePicker, etc.): `Filament\Forms\Components\*`
- **Basis-Component-Klasse** für Type-Hints: `Filament\Schemas\Components\Component`
- **NICHT alle Components sind im selben Namespace!**

```php
// ✅ RICHTIG - Component Type-Hint
use Filament\Schemas\Components\Component;

private function createComponent(): ?Component
{
    return Forms\Components\DatePicker::make('date'); // Extends Component via Field
}
```

### Error: "Cannot redeclare non static ... as static"
→ View-Property darf nicht static sein

### Error: "Class ViewAction not found"
→ `use Filament\Actions;` statt individuelle Action-Imports

### Error: "Property $navigationIcon must be BackedEnum|string|null"
→ Als Methode implementieren oder Heroicon-Enum verwenden

### Error: "Method makeForm does not exist"
→ Verwende `form(Schema $schema)` Methode, nicht `getForms()` oder `makeForm()`

## MIGRATION VON FILAMENT 3 → 4

1. **Forms**: `Form` → `Schema`, `schema()` → `components()`
2. **Actions**: Alle über `Filament\Actions` Namespace
3. **Navigation**: Properties → Methoden
4. **Views**: `protected string $view` (nicht static)
5. **Page Forms**: `HasForms` Interface + `InteractsWithForms` Trait

## BESTE PRAKTIKEN

1. **Immer** Heroicon-Enums für Icons verwenden
2. **Immer** Methoden für Navigation (Group, Label, Icon)
3. **Immer** Schema statt Form in Filament 4
4. **Immer** `$this->form->getState()` für Formulardaten
5. **Niemals** static für View-Property

## PAGE MIT TABLE (InteractsWithTable)

### Korrekte Implementierung einer Page mit Table

```php
<?php

namespace App\Filament\Admin\Pages;

use App\Models\YourModel;
use BackedEnum;
use Filament\Actions;
use Filament\Pages\Page;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class YourTablePage extends Page implements HasTable
{
    use InteractsWithTable;

    // ✅ RICHTIG - View ist NICHT static
    protected string $view = 'filament.admin.pages.your-table-page';

    protected static ?int $navigationSort = 100;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-view-columns';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.administration');
    }

    public static function getNavigationLabel(): string
    {
        return 'Your Table';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(YourModel::query())
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->form([
                        // Form fields here
                    ]),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('name')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('create')
                ->label('Create New')
                ->icon('heroicon-o-plus')
                ->url(route('filament.admin.pages.another-page'))
                ->color('primary'),
        ];
    }
}
```

### Blade View für Table Page

```blade
<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <div class="prose dark:prose-invert max-w-none">
                <h3 class="text-lg font-semibold mb-2">Page Title</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Description of what this table shows.
                </p>
            </div>
        </div>

        {{ $this->table }}
    </div>
</x-filament-panels::page>
```

### Wichtige Punkte für Table Pages

1. **Interface implementieren**: `implements HasTable`
2. **Trait verwenden**: `use InteractsWithTable;`
3. **View nicht static**: `protected string $view` (NICHT `protected static string`)
4. **Table-Methode**: `public function table(Table $table): Table`
5. **Actions mit Namespace**: `Actions\EditAction::make()` statt `EditAction::make()`
6. **Korrekte Action-Methoden**:
   - `->actions([...])` für Row Actions (NICHT `->recordActions()`)
   - `->bulkActions([...])` für Bulk Actions (NICHT `->recordBulkActions()`)

### Häufige Fehler bei Table Pages

```php
// ❌ FALSCH
protected static string $view = 'view.name';  // View darf NICHT static sein
->recordActions([...])                         // Methode existiert nicht
->recordBulkActions([...])                     // Methode existiert nicht
use Filament\Tables\Actions\EditAction;       // Kein direkter Import

// ✅ RICHTIG
protected string $view = 'view.name';          // Non-static
->actions([...])                               // Korrekte Methode
->bulkActions([...])                           // Korrekte Methode
use Filament\Actions;                          // Namespace-Import
Actions\EditAction::make()                     // Mit Namespace-Präfix
```

### Filter mit Custom Query

```php
SelectFilter::make('can_execute')
    ->label('Can Execute')
    ->options([
        1 => 'Yes',
        0 => 'No',
    ])
    ->query(function (Builder $query, array $data) {
        if (isset($data['value'])) {
            $query->where('can_execute', (bool) $data['value']);
        }
    }),
```

### EditAction mit Inline-Form

```php
->actions([
    Actions\EditAction::make()
        ->form([
            Select::make('field1')
                ->label('Field 1')
                ->options([...])
                ->required(),

            Toggle::make('is_active')
                ->label('Active')
                ->inline(false),
        ])
        ->modalWidth('md'),
])
```

### Disabled Fields in EditAction

```php
Actions\EditAction::make()
    ->form([
        Select::make('readonly_field')
            ->options([...])
            ->disabled(),  // Field wird angezeigt aber ist nicht editierbar

        Toggle::make('editable_field')
            ->inline(false),
    ])
```

## VIEW PAGES MIT INFOLIST (ViewRecord)

### Korrekte Implementierung einer View Page

In Filament 4 verwenden View-Pages **Schema** statt Infolist, aber die Entry-Komponenten kommen aus `Filament\Infolists\Components`.

```php
<?php

namespace App\Filament\Admin\Resources\YourResource\Pages;

use App\Filament\Admin\Resources\YourResource;
use Filament\Actions;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewYourRecord extends ViewRecord
{
    protected static string $resource = YourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Name'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->icon('heroicon-o-envelope'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'active' => 'success',
                                'inactive' => 'danger',
                                default => 'gray',
                            }),
                    ])
                    ->columns(2),

                Section::make('Details')
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime('d.m.Y H:i'),
                        TextEntry::make('description')
                            ->markdown()
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),

                Section::make('Related Items')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextEntry::make('item_name')
                                            ->label('Name'),
                                        TextEntry::make('quantity')
                                            ->label('Quantity')
                                            ->numeric(),
                                        TextEntry::make('price')
                                            ->label('Price')
                                            ->money('EUR'),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->items()->count() > 0)
                    ->collapsible(),
            ]);
    }
}
```

### Wichtige Punkte für View Pages

1. **Extends ViewRecord**: `class ViewYourRecord extends ViewRecord`
2. **Method signature**: `public function infolist(Schema $schema): Schema`
3. **Method call**: `return $schema->components([...])` (NICHT `->schema([...])`)
4. **Import-Regeln**:
   - ✅ **Schema**: `use Filament\Schemas\Schema;`
   - ✅ **Layout-Komponenten**: `use Filament\Schemas\Components\{Section, Grid};`
   - ✅ **Entry-Komponenten**: `use Filament\Infolists\Components\{TextEntry, ImageEntry, RepeatableEntry};`

### Häufige Fehler bei View Pages

```php
// ❌ FALSCH - Alte Filament 3 Syntax
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\Section;  // Layout aus falschem Namespace
use Filament\Infolists\Components\Grid;     // Layout aus falschem Namespace

public function infolist(Infolist $infolist): Infolist  // Falscher Type
{
    return $infolist->schema([...]);  // Falsche Methode
}

// ✅ RICHTIG - Filament 4 Syntax
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;     // Layout aus Schemas
use Filament\Schemas\Components\Grid;        // Layout aus Schemas
use Filament\Infolists\Components\TextEntry; // Entries aus Infolists

public function infolist(Schema $schema): Schema
{
    return $schema->components([...]);  // Korrekte Methode
}
```

### Entry-Komponenten Übersicht

**Text & Content**:
- `TextEntry::make('field')` - Text anzeigen
- `TextEntry::make('field')->markdown()` - Markdown-Formatierung
- `TextEntry::make('field')->html()` - HTML-Rendering
- `TextEntry::make('field')->money('EUR')` - Währungsformatierung
- `TextEntry::make('field')->numeric()` - Zahlenformatierung

**Visual**:
- `ImageEntry::make('photo')->disk('public')` - Bild anzeigen
- `ImageEntry::make('photo')->height(100)` - Bildhöhe festlegen
- `IconEntry::make('status')->icon('heroicon-o-check')` - Icon anzeigen

**Badges & Status**:
- `TextEntry::make('status')->badge()` - Als Badge anzeigen
- `TextEntry::make('status')->color('success')` - Badge-Farbe

**Collections**:
- `RepeatableEntry::make('items')` - Wiederholte Einträge (HasMany Relations)

**Conditional Display**:
- `->visible(fn ($record) => $record->condition)` - Bedingte Sichtbarkeit
- `->placeholder('-')` - Platzhalter wenn Wert null

### Error: "Class Filament\Infolists\Infolist not found"
→ In Filament 4 wurde `Infolist` durch `Schema` ersetzt
→ Ändere `public function infolist(Infolist $infolist): Infolist` zu `public function infolist(Schema $schema): Schema`

### Error: "Class Filament\Schemas\Components\TextEntry not found"
→ Entry-Komponenten sind in `Filament\Infolists\Components`, NICHT in `Filament\Schemas\Components`
→ Ändere `use Filament\Schemas\Components\TextEntry;` zu `use Filament\Infolists\Components\TextEntry;`

### Error: "Call to undefined method schema()"
→ Schema verwendet `components()` statt `schema()`
→ Ändere `return $schema->schema([...])` zu `return $schema->components([...])`

### 9. Get-Typ in Closures (WICHTIG!)

```php
// ❌ FALSCH - Alter Filament 3 Namespace
use Filament\Forms;

Forms\Components\TextInput::make('min')
    ->visible(fn (Forms\Get $get) => $get('type') === 'likert');

// ✅ RICHTIG - Filament 4 Namespace
use Filament\Schemas\Components\Utilities\Get;

Forms\Components\TextInput::make('min')
    ->visible(fn (Get $get) => $get('type') === 'likert');
```

**Wichtig**: In Filament 4 wurde `Filament\Forms\Get` verschoben nach `Filament\Schemas\Components\Utilities\Get`.

**Error: "Argument #1 ($get) must be of type Filament\Forms\Get, Filament\Schemas\Components\Utilities\Get given"**
→ Ändere `Forms\Get` zu `Get` und importiere `use Filament\Schemas\Components\Utilities\Get;`

**Anwendungsfälle**:
- `->visible(fn (Get $get) => ...)` - Bedingte Sichtbarkeit
- `->options(fn (Get $get) => ...)` - Dynamische Optionen
- `->disabled(fn (Get $get) => ...)` - Bedingte Deaktivierung
- `->reactive()` + `->afterStateUpdated(fn (Get $get) => ...)` - Reaktive Felder

### 10. PostgreSQL JSON-Spalten und SELECT DISTINCT (WICHTIG!)

PostgreSQL kann `json`-Spalten nicht mit dem Gleichheitsoperator vergleichen. Das führt zu Fehlern bei:
- BelongsToMany-Relationen (SELECT DISTINCT)
- AttachAction mit preloadRecordSelect()
- Jeder Query, die DISTINCT auf einer Tabelle mit JSON-Spalten verwendet

**Error: "could not identify an equality operator for type json"**

#### ✅ BESTE LÖSUNG: JSON zu JSONB konvertieren

PostgreSQL's `jsonb`-Typ unterstützt Gleichheitsoperatoren und funktioniert mit DISTINCT. Außerdem ist `jsonb` effizienter für Speicherung und Indizierung.

```php
// Migration erstellen:
// database/migrations/personnel/2026_01_18_000001_change_json_to_jsonb_columns.php

public function up(): void
{
    // JSON zu JSONB konvertieren
    DB::statement('ALTER TABLE training_feedback_forms ALTER COLUMN schema TYPE jsonb USING schema::jsonb');
}

public function down(): void
{
    // Zurück zu JSON
    DB::statement('ALTER TABLE training_feedback_forms ALTER COLUMN schema TYPE json USING schema::json');
}
```

**Wichtig**: Das Laravel-Cast `'schema' => 'array'` oder `'schema' => 'json'` funktioniert identisch mit beiden PostgreSQL-Typen (json und jsonb).

#### Alternative: Query-Anpassung (falls Migration nicht möglich)

```php
// ❌ FALSCH - SELECT DISTINCT * lädt alle Spalten (inkl. JSON)
return $table
    ->recordTitleAttribute('name')
    ->columns([...]);

// ✅ WORKAROUND - Explizit nur Nicht-JSON-Spalten selektieren
return $table
    ->recordTitleAttribute('name')
    ->modifyQueryUsing(fn ($query) => $query->select([
        'table_name.id',
        'table_name.name',
        'table_name.description',
        'table_name.created_at',
        // NICHT: 'table_name.schema' (JSON-Spalte!)
    ]))
    ->columns([...]);

// ✅ WORKAROUND - Für AttachAction eigene Options verwenden
Actions\AttachAction::make()
    ->recordSelectOptionsQuery(fn ($query) => $query->select(['id', 'name']))
    ->form(fn (Actions\AttachAction $action): array => [
        $action->getRecordSelect()
            ->options(fn () => Model::query()
                ->whereNull('deleted_at')
                ->pluck('name', 'id')
            )
            ->searchable(),
    ])
```

**Betroffene Tabellen im Projekt (Migration bereits vorhanden):**
- `training_feedback_forms` (Spalte: `schema`)
- `training_feedback_responses` (Spalten: `responses`, `uploaded_files`, `bad_result_fields`)
- `training_routes`, `training_route_sections`, `training_locations` (Spalte: `metadata`)
- `exam_registration_forms`, `exam_assessment_forms` (Spalte: `schema`)
- `exam_registrations`, `exam_assessments` (Spalten: `form_responses`, `uploaded_files`, etc.)
- `exam_certificate_layouts` (Spalte: `layout_config`)
- `exam_certificates` (Spalten: `included_assessments`, `certificate_data`)

**Migration**: `database/migrations/personnel/2026_01_18_000001_change_json_to_jsonb_columns.php`
