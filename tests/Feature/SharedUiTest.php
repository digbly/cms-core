<?php

namespace Digbly\Core\Tests\Feature;

use Digbly\Core\Auth\Models\User;
use Digbly\Core\Tests\TestCase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

class SharedUiTest extends TestCase
{
    public function test_shared_components_and_strings_ship_with_the_core(): void
    {
        $this->assertStringContainsString('Card body', Blade::render('<x-ui.card>Card body</x-ui.card>'));
        $this->assertSame('Admin Console', __('common.brandDesc'));
    }

    public function test_the_application_overrides_shared_components_and_strings(): void
    {
        $views = resource_path('views/components/ui');
        $lang = lang_path('en');
        File::ensureDirectoryExists($views);
        File::ensureDirectoryExists($lang);
        File::put($views.'/card.blade.php', 'host card');
        File::put($lang.'/common.php', "<?php return ['brandDesc' => 'Host Console'];");

        try {
            $this->assertSame('host card', Blade::render('<x-ui.card />'));
            $this->assertSame('Host Console', __('common.brandDesc'));
            $this->assertSame('Coming soon', __('common.comingSoon'));
        } finally {
            File::delete([$views.'/card.blade.php', $lang.'/common.php']);
        }
    }

    public function test_make_user_marks_the_email_of_the_core_user_as_verified(): void
    {
        config(['auth.providers.users.model' => User::class]);

        $this->artisan('make:user', ['--name' => 'Jane', '--email' => 'jane@example.com', '--password' => 'secret'])
            ->assertSuccessful();

        $this->assertNotNull(User::sole()->email_verified_at);
    }
}
