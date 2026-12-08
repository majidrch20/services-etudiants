<?php

namespace Tests\Feature;

use App\Models\Administrateur;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Les tests exigent exclusivement SQLite en memoire.');
        }

        Artisan::call('migrate', ['--no-interaction' => true]);
        $this->withoutVite();
    }

    public function test_un_administrateur_peut_se_connecter_sans_modifier_son_mot_de_passe(): void
    {
        $admin = Administrateur::factory()->create(['login' => 'admin.test', 'mot_de_passe_hash' => 'mot-de-passe-fictif']);
        $ancienHash = $admin->mot_de_passe_hash;
        config(['hashing.bcrypt.rounds' => 6]);
        $sessionAvant = $this->app['session']->getId();

        $response = $this->post(route('admin.login.store'), ['login' => 'admin.test', 'password' => 'mot-de-passe-fictif']);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertSame($ancienHash, $admin->fresh()->mot_de_passe_hash);
        $this->assertNotSame($sessionAvant, $this->app['session']->getId());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('admin.test');
    }

    public function test_identifiants_invalides_renvoient_un_message_generique(): void
    {
        Administrateur::factory()->create(['login' => 'admin.test', 'mot_de_passe_hash' => 'mot-de-passe-fictif']);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), ['login' => 'admin.test', 'password' => 'incorrect']);

        $response->assertRedirect(route('admin.login'))->assertSessionHasErrors(['login' => 'Identifiant ou mot de passe incorrect.']);
        $this->assertGuest('admin');
        $this->assertArrayNotHasKey('password', session()->getOldInput());
    }

    public function test_un_identifiant_inconnu_renvoie_la_meme_erreur(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), ['login' => 'inconnu', 'password' => 'incorrect'])
            ->assertSessionHasErrors(['login' => 'Identifiant ou mot de passe incorrect.']);
    }

    public function test_un_invite_est_redirige_vers_la_connexion(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_un_utilisateur_web_n_a_pas_acces_au_dashboard_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_deconnexion_invalide_la_session_administrateur(): void
    {
        $admin = Administrateur::factory()->create();
        $this->actingAs($admin, 'admin');
        $ancienJeton = session()->token();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertNotSame($ancienJeton, session()->token());
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_les_tentatives_excessives_sont_bloquees_puis_expirent(): void
    {
        Administrateur::factory()->create(['login' => 'admin.test', 'mot_de_passe_hash' => 'mot-de-passe-fictif']);
        $this->freezeTime();

        for ($tentative = 0; $tentative < 5; $tentative++) {
            $this->from(route('admin.login'))->post(route('admin.login.store'), ['login' => 'admin.test', 'password' => 'incorrect'])
                ->assertSessionHasErrors(['login' => 'Identifiant ou mot de passe incorrect.']);
        }

        $this->from(route('admin.login'))->post(route('admin.login.store'), ['login' => 'admin.test', 'password' => 'mot-de-passe-fictif'])
            ->assertSessionHasErrors(['login' => 'Trop de tentatives. Veuillez réessayer dans une minute.']);
        $this->assertGuest('admin');

        $this->travel(61)->seconds();
        $this->post(route('admin.login.store'), ['login' => 'admin.test', 'password' => 'mot-de-passe-fictif'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
    }

    public function test_le_formulaire_affiche_un_jeton_csrf_et_valide_les_champs(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('name="_token"', false);

        $this->from(route('admin.login'))->post(route('admin.login.store'), [])
            ->assertSessionHasErrors(['login', 'password']);
    }
}
