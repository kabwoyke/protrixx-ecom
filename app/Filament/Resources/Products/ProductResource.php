<?php

namespace App\Filament\Resources\Products;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Details')->columns(2)->schema([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                        // Changing a live slug would break shared links, so only fill it on create.
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->required()->alphaDash()->maxLength(255)->unique(),
                Textarea::make('description')->rows(5)->maxLength(5000)->columnSpanFull(),
                Select::make('categories')->relationship('categories', 'name')->multiple()->preload()->columnSpanFull(),
                Toggle::make('is_active')->label('Visible in the shop')->default(true),
                Toggle::make('is_featured')->label('Featured on the home page'),
            ]),
            Section::make('Photos')->description('JPG, PNG or WebP, up to 5 MB each. The first photo is the main one.')->schema([
                SpatieMediaLibraryFileUpload::make('images')
                    ->hiddenLabel()
                    ->collection('images')
                    ->disk('public')
                    ->visibility('public')
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(8)
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    // Very large images exhaust PHP memory during conversion.
                    ->rule('dimensions:max_width=6000,max_height=6000'),
            ]),
            Section::make('Price and stock')->description('Add one row per size or colour. A simple product needs just one.')->schema([
                Repeater::make('variants')
                    ->hiddenLabel()
                    ->relationship()
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel('Add variant')
                    ->columns(3)
                    ->schema([
                        TextInput::make('sku')->label('SKU')->required()->maxLength(64)->distinct()->unique(),
                        TextInput::make('price')
                            ->label('Price (KES)')
                            ->required()
                            ->inputMode('decimal')
                            // Kept as text so the amount never passes through a float.
                            ->regex('/^\d{1,9}(\.\d{1,2})?$/')
                            ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (preg_match('/^\d{1,9}(\.\d{1,2})?$/', (string) $value) && Money::shillings((string) $value)->cents < 100) {
                                    $fail('The price must be at least KES 1.');
                                }
                            })
                            ->formatStateUsing(fn (int|string|null $state): ?string => is_int($state)
                                ? sprintf('%d.%02d', intdiv($state, 100), $state % 100)
                                : $state)
                            ->dehydrateStateUsing(fn (string $state): Money => Money::shillings($state)),
                        TextInput::make('stock')
                            ->required()
                            ->integer()
                            ->minValue(fn (?ProductVariant $record): int => $record->reserved ?? 0)
                            ->maxValue(1_000_000)
                            ->default(0),
                        KeyValue::make('attributes')
                            ->label('Options')
                            ->keyLabel('Option (e.g. Size)')
                            ->valueLabel('Value (e.g. M)')
                            ->addActionLabel('Add option')
                            ->columnSpanFull(),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['variants', 'media']))
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')->label('Photo')->collection('images')->conversion('card')->visibility('public')->limit(1),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('price')->state(fn (Product $record): string => ($record->hasPriceRange() ? 'From ' : '').$record->lowestPrice()->format()),
                TextColumn::make('stock')->state(fn (Product $record): int => $record->variants->sum(fn (ProductVariant $variant) => $variant->available())),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                IconColumn::make('is_active')->label('Visible')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Visible'),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
