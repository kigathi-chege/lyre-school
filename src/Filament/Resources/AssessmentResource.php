<?php

namespace Lyre\School\Filament\Resources;

use Lyre\School\Filament\Resources\AssessmentResource\Pages;
use Lyre\School\Models\Assessment;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\RichEditor;
use Illuminate\Support\Facades\Auth;
use Lyre\Facet\Filament\RelationManagers\FacetValuesRelationManager;
use UnitEnum;

class AssessmentResource extends Resource
{
    protected static ?string $model = Assessment::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return 'School';
    }

    protected static ?int $navigationSort = 2;

    public static function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('tasks')
                    ->label('Tasks (Questions)')
                    ->relationship(
                        name: 'tasks',
                        titleAttribute: 'name',
                    )
                    ->searchable()
                    ->multiple()
                    ->columnSpanFull(),
                RichEditor::make('description')
                    ->columnSpanFull(),
                Forms\Components\Select::make('categories')
                    ->label('Categories')
                    ->relationship(
                        name: 'facetValues',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn() => \Lyre\Facet\Models\FacetValue::query(),
                    )
                    ->preload()
                    ->searchable()
                    ->multiple()
                    ->getOptionLabelFromRecordUsing(fn($record) => "{$record->name} ({$record->facet_name})")
                    ->saveRelationshipsUsing(static function ($component, $record, $state) {
                        if (!empty($state)) {
                            $record->attachFacetValues($state);
                        }
                    }),
                Forms\Components\DatePicker::make('published_at')
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TagsColumn::make('facetValues.name')
                    ->label('Categories')
                    ->limit(3),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                \Filament\Actions\EditAction::make(),
            ])
            ->toolbarActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            FacetValuesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssessments::route('/'),
            'create' => Pages\CreateAssessment::route('/create'),
            'edit' => Pages\EditAssessment::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        $userClass = config('auth.providers.users.model', \App\Models\User::class);
        return Auth::user()->can('update', new Assessment);
    }
}
