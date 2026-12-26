<?php

namespace Digbly\Core\Tests\Unit\Support;

use Digbly\Core\Contracts\Setting;
use Digbly\Core\Contracts\ThemeSetting;
use Digbly\Core\Support\SettingsRegistry;
use Digbly\Core\Support\ThemeSettingsRegistry;
use Digbly\Core\Tests\TestCase;

class SettingDefinitionTest extends TestCase
{
    public function test_a_definition_registers_itself_when_the_statement_ends(): void
    {
        app(Setting::class)->make('title')->label('Title')->default('Site')->translatable()->disableShowApi();

        $definition = SettingsRegistry::all()['title'];

        $this->assertSame('Title', $definition['label']);
        $this->assertSame('Site', $definition['default']);
        $this->assertTrue($definition['translatable']);
        $this->assertFalse($definition['show_api']);
    }

    public function test_add_registers_once_with_defaults(): void
    {
        $setting = app(Setting::class)->make('limit');
        $setting->type('integer')->rules(['integer'])->add();
        SettingsRegistry::flush();

        unset($setting);

        $this->assertSame([], SettingsRegistry::all(), 'An added definition must not register again.');
    }

    public function test_with_added_prevents_automatic_registration(): void
    {
        app(Setting::class)->make('skipped')->withAdded(true);
        app(ThemeSetting::class)->make('skipped')->withAdded(true);

        $this->assertSame([], SettingsRegistry::all());
        $this->assertSame([], ThemeSettingsRegistry::all());
    }

    public function test_theme_setting_definition(): void
    {
        app(ThemeSetting::class)->make('color')->type('color')->default('#fff');

        $this->assertSame(
            ['key' => 'color', 'label' => 'color', 'show_api' => true, 'default' => '#fff', 'type' => 'color'],
            ThemeSettingsRegistry::all()['color']
        );
    }
}
