<?php

namespace Digbly\Core\Tests;

use Digbly\Core\Auth\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Translation\FileLoader;
use phpseclib3\Crypt\RSA as LegacyRSA;
use phpseclib4\Crypt\RSA;
use ReflectionClass;

/**
 * Runs the built-in Admin, Auth and Blog features the way a host application
 * does: with their settings registered and the core user behind the guards.
 */
abstract class FeatureTestCase extends TestCase
{
    protected bool $keepBuiltInSettings = true;

    /**
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Hosts publish the Laravel language files; the translation loader in
        // use does not fall back to the ones bundled with the framework.
        $this->app['translation.loader']->addPath(
            dirname((new ReflectionClass(FileLoader::class))->getFileName()).'/lang'
        );

        // Laravel registers this listener in every real application.
        Event::listen(Registered::class, SendEmailVerificationNotification::class);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('auth.defaults.guard', 'api');
        $app['config']->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);

        // Resolving a guest on the passport guard needs keys, which a real
        // application creates with `passport:keys`.
        $app['config']->set('passport.private_key', $this->passportKeys()['private']);
        $app['config']->set('passport.public_key', $this->passportKeys()['public']);
    }

    /**
     * @return array{private: string, public: string}
     */
    private function passportKeys(): array
    {
        if (self::$passportKeys === null) {
            // Passport accepts either major of phpseclib, as `passport:keys` does.
            $key = class_exists(LegacyRSA::class) ? LegacyRSA::createKey(2048) : RSA::createKey(2048);

            self::$passportKeys = ['private' => (string) $key, 'public' => (string) $key->getPublicKey()];
        }

        return self::$passportKeys;
    }
}
