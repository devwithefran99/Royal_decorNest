<?php

namespace App\Filament\Pages\Content;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/** The shop's numbers on the website's home and About pages. */
class HomepageSections extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Homepage Sections';

    protected static ?string $title = 'Homepage Sections';

    protected static ?string $slug = 'homepage-sections';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::numbers());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Shop numbers')
                ->description('Shown on the home page and on About Us. Leave a box empty to hide that number.')
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    self::number('followers', 'Facebook followers', '230K+')->helperText('Facebook does not update this by itself.'),
                    self::number('products', 'Products', '1000+'),
                    self::number('rating', 'Rating', '4.8★')->helperText('Home page only. Use the real rating of the Facebook page.'),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $name => $value) {
            Setting::put("numbers.{$name}", $value);
        }

        Notification::make()->title('Saved. The website shows it now.')->success()->send();
    }

    private static function number(string $name, string $label, string $example): TextInput
    {
        return TextInput::make($name)->label($label)->placeholder("e.g. {$example}")->maxLength(10);
    }
}
