<?php

namespace App\Services\Standards;

use App\Enums\EnrollmentStatus;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * F-075: an institution's cohorts as a OneRoster 1.1 bulk CSV package (orgs, academic sessions, courses, classes, users,
 * enrollments and the manifest), for import into a school's SIS or LMS.
 * Learners under 18 are exported with their first name only and no email.
 */
class OneRosterExport
{
    private const FILES = [
        'orgs' => ['sourcedId', 'status', 'dateLastModified', 'name', 'type', 'identifier', 'parentSourcedId'],
        'academicSessions' => ['sourcedId', 'status', 'dateLastModified', 'title', 'type', 'startDate', 'endDate', 'parentSourcedId', 'schoolYear'],
        'courses' => ['sourcedId', 'status', 'dateLastModified', 'schoolYearSourcedId', 'title', 'courseCode', 'grades', 'orgSourcedId', 'subjects', 'subjectCodes'],
        'classes' => ['sourcedId', 'status', 'dateLastModified', 'title', 'grades', 'courseSourcedId', 'classCode', 'classType', 'location', 'schoolSourcedId', 'termSourcedIds', 'subjects', 'subjectCodes', 'periods'],
        'users' => ['sourcedId', 'status', 'dateLastModified', 'enabledUser', 'orgSourcedIds', 'role', 'username', 'userIds', 'givenName', 'familyName', 'middleName', 'identifier', 'email', 'sms', 'phone', 'agentSourcedIds', 'grades', 'password'],
        'enrollments' => ['sourcedId', 'status', 'dateLastModified', 'classSourcedId', 'schoolSourcedId', 'userSourcedId', 'role', 'primary', 'beginDate', 'endDate'],
    ];

    private const ABSENT = ['categories', 'classResources', 'courseResources', 'demographics', 'lineItems', 'resources', 'results'];

    /**
     * Every file's rows, header first.
     *
     * @return array<string, list<list<string>>>
     */
    public function tables(Institution $institution): array
    {
        $org = $institution->sourced_id;
        $now = now()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $tables = collect(self::FILES)->map(fn (array $header): array => [$header])->all();
        $tables['orgs'][] = [$org, 'active', $now, $institution->name_en, 'school', $institution->sourced_id, ''];

        $cohorts = $institution->cohorts()->with(['course', 'tutor.studentProfile'])->orderBy('id')->get();
        $users = [];
        $courses = [];

        foreach ($cohorts as $cohort) {
            /** @var Cohort $cohort */
            $term = 'term-'.$cohort->id;
            $start = $cohort->starts_on;
            $end = $start?->copy()->addWeeks(max(1, (int) $cohort->course->duration_weeks));
            $tables['academicSessions'][] = [$term, 'active', $now, $cohort->name, 'term', (string) $start?->toDateString(), (string) $end?->toDateString(), '', (string) ($start?->year ?? '')];

            $course = 'course-'.$cohort->course_id;
            if (! isset($courses[$course])) {
                $courses[$course] = true;
                $codes = collect($cohort->course->curriculum_codes ?? [])->where('board', $institution->curriculum_board)->pluck('code')->filter()->implode(',');
                $tables['courses'][] = [$course, 'active', $now, '', $cohort->course->title_en, $cohort->course->slug, '', $org, 'Arabic', $codes];
            }

            $class = 'cohort-'.$cohort->id;
            $tables['classes'][] = [$class, 'active', $now, $cohort->name, '', $course, 'C'.$cohort->id, 'scheduled', '', $org, $term, 'Arabic', '', ''];

            if ($cohort->tutor) {
                $users[$cohort->tutor->id] = [$cohort->tutor, 'teacher'];
                $tables['enrollments'][] = ['enr-t-'.$cohort->id, 'active', $now, $class, $org, 'user-'.$cohort->tutor->id, 'teacher', 'true', (string) $start?->toDateString(), ''];
            }

            $enrollments = $cohort->enrollments()->whereIn('status', [EnrollmentStatus::Active, EnrollmentStatus::Completed])->with('user.studentProfile')->orderBy('id')->get();
            foreach ($enrollments as $enrollment) {
                /** @var Enrollment $enrollment */
                $users[$enrollment->user_id] ??= [$enrollment->user, 'student'];
                $tables['enrollments'][] = ['enr-'.$enrollment->id, 'active', $now, $class, $org, 'user-'.$enrollment->user_id, 'student', 'false',
                    (string) $enrollment->enrolled_at?->toDateString(), (string) $enrollment->completed_at?->toDateString()];
            }
        }

        foreach ($users as [$user, $role]) {
            /** @var User $user */
            $minor = $role === 'student' && $user->isMinor();
            $parts = preg_split('/\s+/', trim($user->name), 2) ?: [$user->name];
            $tables['users'][] = [
                'user-'.$user->id, 'active', $now, 'true', $org, $role, $minor ? 'learner-'.$user->id : (string) $user->email, '',
                $parts[0], $minor ? '' : ($parts[1] ?? ''), '', (string) $user->id, $minor ? '' : (string) $user->email, '', '', '', '', '',
            ];
        }

        return $tables;
    }

    /** Writes the package to a temporary zip file and returns its path; the caller deletes it. */
    public function zip(Institution $institution): string
    {
        $path = tempnam(sys_get_temp_dir(), 'oneroster').'.zip';
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the OneRoster package.');
        }

        $manifest = [['propertyName', 'value'], ['manifest.version', '1.0'], ['oneroster.version', '1.1']];
        foreach ($this->tables($institution) as $name => $rows) {
            $zip->addFromString($name.'.csv', $this->csv($rows));
            $manifest[] = ['file.'.$name, 'bulk'];
        }
        foreach (self::ABSENT as $name) {
            $manifest[] = ['file.'.$name, 'absent'];
        }
        $manifest[] = ['source.systemName', config('app.name')];
        $zip->addFromString('manifest.csv', $this->csv($manifest));
        $zip->close();

        return $path;
    }

    public function filename(Institution $institution): string
    {
        return 'oneroster-'.Str::slug($institution->name_en).'-'.now()->format('Ymd').'.zip';
    }

    /** @param  list<list<string>>  $rows */
    private function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row, escape: '');
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
