<?php

namespace Tests\Feature;

use App\Models\CollegeMembership;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Tests\PostgresTestCase;

final class SessionTest extends PostgresTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['sanctum.stateful' => ['127.0.0.1:5173']]);
        $this->withCredentials()->withHeader('Origin', 'http://127.0.0.1:5173');
    }

    public function test_guest_gets_json_even_without_accept_header(): void
    {
        $this->get('/api/me')->assertUnauthorized()->assertExactJson(['message' => 'Требуется вход.']);
        $this->getJson('/api/colleges/1/membership')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
        $this->withToken('invalid')->getJson('/api/me')->assertUnauthorized();
    }

    public function test_first_party_session_is_required_for_login(): void
    {
        $user = User::factory()->create();
        $this->withHeader('Origin', 'https://other.example.test')
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(419);
        $this->assertGuest('web');
    }

    public function test_invalid_credentials_and_blocked_account_give_the_same_error(): void
    {
        $active = User::factory()->create();
        $blocked = User::factory()->create(['status' => 'blocked']);
        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);

        foreach ([[$active->email, 'wrong'], [$blocked->email, 'password'], ['absent@example.test', 'password']] as [$email, $password]) {
            $this->postJson('/api/login', compact('email', 'password'))
                ->assertUnauthorized()->assertExactJson(['message' => 'Неверный email или пароль.']);
            $this->assertGuest('web');
        }
    }

    public function test_repeated_failed_logins_are_limited(): void
    {
        $credentials = ['email' => 'absent@example.test', 'password' => 'wrong'];
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', $credentials)->assertUnauthorized();
        }

        $this->postJson('/api/login', $credentials)->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_csrf_login_and_logout_with_real_session_cookies(): void
    {
        // Laravel обычно пропускает CSRF в PHPUnit. Включаем штатную проверку для этого теста.
        $this->app->instance(config('sanctum.middleware.validate_csrf_token'), new class($this->app, app('encrypter')) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        $member = CollegeMembership::factory()->student()->create();
        $credentials = ['email' => $member->user->email, 'password' => 'password'];
        $url = "/api/colleges/{$member->college_id}/membership";
        $csrf = $this->getJson('/sanctum/csrf-cookie')->assertNoContent();
        $this->useSessionFrom($csrf);
        $this->postJson('/api/login', $credentials)->assertStatus(419);
        $this->useSessionFrom($csrf);

        $login = $this->postJson('/api/login', $credentials, $this->csrfHeader($csrf))->assertNoContent();
        $this->assertNotSame($csrf->getCookie(config('session.cookie'))->getValue(), $login->getCookie(config('session.cookie'))->getValue());
        $this->useSessionFrom($login);
        $this->getJson($url)->assertOk()->assertJsonPath('membership_id', $member->id);

        $this->useSessionFrom($login);
        $this->postJson('/api/logout', [], $this->csrfHeader($csrf))->assertStatus(419);
        $this->useSessionFrom($login);
        $this->postJson('/api/logout', [], $this->csrfHeader($login))->assertNoContent();

        // Повторяем запрос именно с прежней cookie, а не с новой анонимной сессией.
        $this->useSessionFrom($login);
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_me_and_college_route_use_only_current_memberships(): void
    {
        $student = CollegeMembership::factory()->student()->create();
        $teacher = CollegeMembership::factory()->for($student->user)->teacher()->create();
        $foreign = CollegeMembership::factory()->teacher()->create();
        $this->actingAs($student->user, 'web');

        $this->getJson('/api/me')->assertOk()->assertExactJson([
            'user_id' => $student->user_id,
            'memberships' => [
                ['college_id' => $student->college_id, 'college_name' => $student->college->name,
                    'membership_id' => $student->id, 'roles' => ['student'], 'profile_id' => null],
                ['college_id' => $teacher->college_id, 'college_name' => $teacher->college->name,
                    'membership_id' => $teacher->id, 'roles' => ['teacher'], 'profile_id' => null],
            ],
        ]);

        $spoof = "college_id={$foreign->college_id}&membership_id={$foreign->id}&membership=other&role=teacher";
        $this->getJson("/api/colleges/{$student->college_id}/membership?{$spoof}")
            ->assertOk()->assertJsonPath('membership_id', $student->id)->assertJsonPath('roles', ['student']);
        $this->getJson("/api/colleges/{$teacher->college_id}/membership")
            ->assertOk()->assertJsonPath('roles', ['teacher']);
        $this->getJson("/api/colleges/{$foreign->college_id}/membership?college_id={$student->college_id}")
            ->assertForbidden()->assertExactJson(['message' => 'Доступ запрещён.']);
        $this->getJson('/api/colleges/9223372036854775807/membership')->assertForbidden();
        $this->getJson('/api/colleges/9223372036854775808/membership')->assertNotFound();
        $this->getJson('/api/colleges/bad/membership')->assertNotFound();
    }

    public function test_access_is_rechecked_after_membership_college_or_role_changes(): void
    {
        $member = CollegeMembership::factory()->student()->create();
        $other = CollegeMembership::factory()->for($member->user)->teacher()->create();
        $third = CollegeMembership::factory()->for($member->user)->student()->create();
        $this->actingAs($member->user, 'web');
        $this->getJson('/api/me')->assertJsonCount(3, 'memberships');

        $member->forceFill(['status' => 'blocked'])->save();
        $other->college->forceFill(['status' => 'blocked'])->save();
        $third->roles()->delete();

        foreach ([$member, $other, $third] as $disabled) {
            $this->getJson("/api/colleges/{$disabled->college_id}/membership")->assertForbidden();
        }
        $this->getJson('/api/me')->assertOk()->assertJsonPath('memberships', []);
    }

    public function test_blocked_account_loses_existing_session(): void
    {
        $user = User::factory()->create();
        $login = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertNoContent();
        $user->forceFill(['status' => 'blocked'])->save();
        $this->useSessionFrom($login);
        $this->getJson('/api/me')->assertForbidden();
        $this->useSessionFrom($login);
        $this->getJson('/api/me')->assertUnauthorized();
    }

    private function csrfHeader(TestResponse $response): array
    {
        return ['X-XSRF-TOKEN' => $response->getCookie('XSRF-TOKEN', false)->getValue()];
    }

    private function useSessionFrom(TestResponse $response): void
    {
        // В одном тесте контейнер общий. Заново читаем пользователя и данные сессии из хранилища.
        Auth::forgetGuards();
        Auth::shouldUse('web');
        session()->flush();
        $name = config('session.cookie');
        $this->withUnencryptedCookie($name, $response->getCookie($name, false)->getValue());
    }
}
