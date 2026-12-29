<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\CollegeMembership;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PostgresTestCase;

class CollegeAccessTest extends PostgresTestCase
{
    public function test_demo_can_be_seeded_twice_with_different_roles_per_college(): void
    {
        $this->seed();
        $ivan = User::where('email', 'ivan@example.test')->sole();
        $ids = $ivan->memberships()->orderBy('id')->pluck('id')->all();
        $this->seed();

        $this->assertSame($ivan->password, $ivan->fresh()->password);
        $this->assertCount(2, $ids);
        $this->assertSame($ids, $ivan->memberships()->orderBy('id')->pluck('id')->all());
        $first = College::where('code', 'demo-a')->sole();
        $second = College::where('code', 'demo-b')->sole();
        $student = $ivan->memberships()->whereBelongsTo($first)->sole();
        $teacher = $ivan->memberships()->whereBelongsTo($second)->sole();
        $this->assertSame('student', $student->roles()->sole()->role);
        $this->assertSame('teacher', $teacher->roles()->sole()->role);
        $maria = User::where('email', 'teacher@example.test')->sole();
        $this->assertSame('teacher', $maria->memberships()->whereBelongsTo($first)->sole()->roles()->sole()->role);
    }

    public function test_factories_support_shared_colleges_and_multiple_roles(): void
    {
        $college = College::factory()->create();
        $member = CollegeMembership::factory()->for($college)->student()->teacher()->create();
        $other = CollegeMembership::factory()->for($member->user)->student()->create();

        $this->assertNotSame($college->id, $other->college_id);
        $this->assertEqualsCanonicalizing(['student', 'teacher'], $member->roles->pluck('role')->all());
        $this->assertSame('student', $other->roles()->sole()->role);
        $this->assertTrue($other->roles()->sole()->membership->is($other));
    }

    public function test_role_cannot_reference_another_college(): void
    {
        $member = CollegeMembership::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        DB::table('college_membership_roles')->insert([
            'college_id' => College::factory()->create()->id,
            'membership_id' => $member->id,
            'role' => 'teacher',
        ]);
    }

    public function test_audit_actor_cannot_reference_another_college(): void
    {
        $event = $this->auditEvent();
        $event['college_id'] = College::factory()->create()->id;
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23503');
        DB::table('domain_audit_logs')->insert($event);
    }

    public function test_user_cannot_have_duplicate_membership(): void
    {
        $member = CollegeMembership::factory()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        CollegeMembership::factory()->for($member->user)->for($member->college)->create();
    }

    public function test_duplicate_role_is_rejected(): void
    {
        $member = CollegeMembership::factory()->student()->create();
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23505');
        $member->roles()->forceCreate(['college_id' => $member->college_id, 'role' => 'student']);
    }

    public static function invalidValues(): array
    {
        return [
            ['users', 'status'],
            ['colleges', 'status'],
            ['college_memberships', 'status'],
            ['college_membership_roles', 'role'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_access_fields_are_constrained(string $table, string $field): void
    {
        $member = CollegeMembership::factory()->teacher()->create();
        $id = match ($table) {
            'users' => $member->user_id,
            'colleges' => $member->college_id,
            'college_memberships' => $member->id,
            'college_membership_roles' => $member->roles()->sole()->id,
        };

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23514');
        DB::table($table)->where('id', $id)->update([$field => 'unknown']);
    }

    public static function auditChanges(): array
    {
        return [
            ['UPDATE domain_audit_logs SET action = ? WHERE id = ?'],
            ['DELETE FROM domain_audit_logs WHERE id = ?'],
        ];
    }

    #[DataProvider('auditChanges')]
    public function test_audit_is_append_only(string $sql): void
    {
        $id = DB::table('domain_audit_logs')->insertGetId($this->auditEvent());
        $this->assertDatabaseHas('domain_audit_logs', ['id' => $id, 'action' => 'membership.created']);
        $this->expectException(QueryException::class);
        $this->expectExceptionCode('55000');
        DB::statement($sql, str_starts_with($sql, 'UPDATE') ? ['changed', $id] : [$id]);
    }

    private function auditEvent(): array
    {
        $member = CollegeMembership::factory()->teacher()->create();

        return [
            'college_id' => $member->college_id,
            'actor_membership_id' => $member->id,
            'action' => 'membership.created',
            'entity_type' => 'college_membership',
            'entity_id' => $member->id,
            'safe_summary' => '{"status":"active"}',
        ];
    }
}
