<?php

namespace App\Filament\Pages\Content;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

/** The shop's numbers and some photos on the website's home and About pages. */
class HomepageSections extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Homepage & About';

    protected static ?string $title = 'Homepage & About';

    protected static ?string $slug = 'homepage-sections';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([...Setting::numbers(), ...Setting::photos()]);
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
            Section::make('Kitchen Delights photos')
                ->description('On the home page. Upright photos look best. Empty = the original photo is shown.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    self::photo('kitchen_1', 'Left photo'),
                    self::photo('kitchen_2', 'Right photo'),
                ]),
            Section::make('About Us photos')
                ->description('Empty = the original photo is shown.')
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    self::photo('about_hero', 'Top photo')->helperText('Best with no background (transparent PNG or WebP).'),
                    self::photo('about_story_1', 'Who we are: big photo')->helperText('An upright photo looks best. The edges may be cut.'),
                    self::photo('about_story_2', 'Who we are: small photo')->helperText('An upright photo looks best. The edges may be cut.'),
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
        $data = $this->form->getState();

        foreach (Setting::NUMBERS as $name) {
            Setting::put("numbers.{$name}", $data[$name]);
        }
        foreach (Setting::PHOTOS as $name) {
            Setting::putPhoto($name, $data[$name]);
        }

        Notification::make()->title('Saved. The website shows it now.')->success()->send();
    }

    private static function photo(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('sections')
            ->visibility('public')
            ->maxSize(5120)
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1200')
            ->automaticallyResizeImagesToHeight('1200')
            ->automaticallyUpscaleImagesWhenResizing(false);
    }

    private static function number(string $name, string $label, string $example): TextInput
    {
        return TextInput::make($name)->label($label)->placeholder("e.g. {$example}")->maxLength(10);
    }
}
