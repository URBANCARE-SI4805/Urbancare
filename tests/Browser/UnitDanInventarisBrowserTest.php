<?php

namespace Tests\Browser;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class UnitDanInventarisBrowserTest extends DuskTestCase
{
    /**
     * Skenario E2E pengujian alur login admin dan akses halaman unit penanganan serta inventaris material (PBI-05).
     */
    public function testUnitDanInventarisAdmin(): void
    {
        if (! User::where('email', 'admin@urbancare.test')->exists()) {
            $this->seed(UserSeeder::class);
        }

        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->assertPathIs('/login')
                ->type('email', 'admin@urbancare.test')
                ->type('password', 'password')
                ->press('Masuk')
                ->waitForLocation('/admin/dashboard')
                ->visit('/admin/unit')
                ->assertPathIs('/admin/unit')
                ->assertSee('Unit Penanganan')
                ->visit('/admin/inventaris')
                ->assertPathIs('/admin/inventaris')
                ->assertSee('Inventaris Material');
        });
    }
}
