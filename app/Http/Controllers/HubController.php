<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class HubController extends Controller
{
    public function results(): Response
    {
        return Inertia::render('Admin/Hub', [
            'title' => 'Result control',
            'subtitle' => 'Exams, marks, merit, public results and question papers.',
            'links' => [
                ['name' => 'Exams', 'href' => '/r/exams', 'hint' => 'Create and publish exam sessions'],
                ['name' => 'Marks entry', 'href' => '/marks', 'hint' => 'CQ / MCQ / Practical marks'],
                ['name' => 'Results & GPA', 'href' => '/results', 'hint' => 'Class sheets and merit'],
                ['name' => 'Marksheet settings', 'href' => '/settings/marksheet', 'hint' => 'Signature and watermark'],
                ['name' => 'Point control', 'href' => '/points', 'hint' => 'Grading scale and GPA'],
                ['name' => 'Question papers', 'href' => '/question-papers', 'hint' => 'Build from bank and print'],
                ['name' => 'Exam routine', 'href' => '/r/exam-routines', 'hint' => 'Dates, halls and rooms'],
                ['name' => 'Admit cards', 'href' => '/admit-cards', 'hint' => 'Class or selected students'],
                ['name' => 'Seat plan', 'href' => '/seat-plan', 'hint' => 'Print seating charts'],
                ['name' => 'Public result', 'href' => '/results/public', 'hint' => 'Open public result page'],
            ],
        ]);
    }

    public function control(): Response
    {
        return Inertia::render('Admin/Hub', [
            'title' => 'Control panel',
            'subtitle' => 'School-wide setup, users, backup and extra lists.',
            'links' => [
                ['name' => 'Print & Generate', 'href' => '/print', 'hint' => 'Admit, ID, certificate, marksheet', 'group' => 'Print & cards'],
                ['name' => 'Generate testimonials', 'href' => '/print/testimonials', 'hint' => 'Print testimonials', 'group' => 'Print & cards'],
                ['name' => 'Certificate Generate', 'href' => '/print/pass-certificates', 'hint' => 'Pass certificates only', 'group' => 'Print & cards'],
                ['name' => 'Marksheet Generate', 'href' => '/print/marksheets', 'hint' => 'Open student marksheets', 'group' => 'Print & cards'],
                ['name' => 'Card settings', 'href' => '/settings/certificate', 'hint' => 'Testimonials, certificates, marksheets, admit & ID', 'group' => 'Print & cards'],
                ['name' => 'General settings', 'href' => '/settings/general', 'hint' => 'Name and branding', 'group' => 'School setup'],
                ['name' => 'Academic setup', 'href' => '/academics', 'hint' => 'Classes and groups', 'group' => 'School setup'],
                ['name' => 'Point control', 'href' => '/points', 'hint' => 'GPA scale', 'group' => 'School setup'],
                ['name' => 'Setup entries', 'href' => '/r/setup-entries', 'hint' => 'Houses, clubs', 'group' => 'School setup'],
                ['name' => 'Users', 'href' => '/staff', 'hint' => 'Staff logins', 'group' => 'Access & system'],
                ['name' => 'Roles', 'href' => '/roles', 'hint' => 'Permissions', 'group' => 'Access & system'],
                ['name' => 'Notification notes', 'href' => '/r/notification-notes', 'hint' => 'Templates', 'group' => 'Access & system'],
                ['name' => 'Backup', 'href' => '/backup', 'hint' => 'Database copy', 'group' => 'Access & system'],
            ],
        ]);
    }
}
