<?php

namespace Tests\Unit;

use App\Models\Alumni;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Yearbook;
use PHPUnit\Framework\TestCase;

/**
 * Business rules that need no database: who may publish, who sees which
 * yearbook edition, and how log entries are coloured.
 */
class DomainRulesTest extends TestCase
{
    private function user(string $role, string $status = 'active', bool $canPublish = false): User
    {
        return (new User())->forceFill(['role' => $role, 'status' => $status, 'can_publish' => $canPublish]);
    }

    private function alumni(string $strand, int $year): Alumni
    {
        return (new Alumni())->forceFill(['strand' => $strand, 'year_graduated' => $year]);
    }

    private function yearbook(int $year, ?string $strand, string $status = 'published'): Yearbook
    {
        return (new Yearbook())->forceFill(['batch_year' => $year, 'strand' => $strand, 'status' => $status]);
    }

    public function test_publishing_permission_by_role(): void
    {
        $this->assertTrue($this->user('admin')->canPublish());
        $this->assertTrue($this->user('editor', 'active', true)->canPublish());
        $this->assertFalse($this->user('editor')->canPublish(), 'editors need the permission');
        $this->assertFalse($this->user('alumnus', 'active', true)->canPublish());
        $this->assertFalse($this->user('admin', 'inactive')->canPublish(), 'deactivated accounts cannot publish');
    }

    public function test_staff_roles(): void
    {
        $this->assertTrue($this->user('admin')->isStaff());
        $this->assertTrue($this->user('editor')->isStaff());
        $this->assertFalse($this->user('alumnus')->isStaff());
        $this->assertSame('Yearbook Editor', $this->user('editor')->roleLabel());
    }

    public function test_yearbook_visibility_rules(): void
    {
        $stem2019 = $this->alumni('STEM', 2019);

        $this->assertTrue($this->yearbook(2019, null)->isVisibleTo($stem2019), 'whole-batch edition');
        $this->assertTrue($this->yearbook(2019, 'STEM')->isVisibleTo($stem2019), 'own strand edition');
        $this->assertFalse($this->yearbook(2019, 'ABM')->isVisibleTo($stem2019), 'other strand edition');
        $this->assertFalse($this->yearbook(2020, null)->isVisibleTo($stem2019), 'other batch');
        $this->assertFalse($this->yearbook(2019, null, 'unpublished')->isVisibleTo($stem2019), 'unpublished');
        $this->assertFalse($this->yearbook(2019, null)->isVisibleTo(null), 'no alumni record');
    }

    public function test_audit_log_tone_and_group(): void
    {
        $log = fn($action) => (new AuditLog())->forceFill(['action' => $action]);

        $this->assertSame('danger', $log('yearbook.deleted')->tone);
        $this->assertSame('danger', $log('yearbook.unpublished')->tone);
        $this->assertSame('success', $log('yearbook.published')->tone);
        $this->assertSame('success', $log('account.approved')->tone);
        $this->assertSame('warn', $log('account.password_reset')->tone);
        $this->assertSame('info', $log('alumni.updated')->tone);
        $this->assertSame('yearbook', $log('yearbook.deleted')->group);
    }
}
