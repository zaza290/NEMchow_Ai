<?php

namespace Tests\Unit;

use App\Services\CampusKnowledgeService;
use Tests\TestCase;

class CampusKnowledgeServiceTest extends TestCase
{
    public function test_all_fifteen_academic_records_are_retrievable_by_their_program_names(): void
    {
        $records = $this->dataset();
        $programs = array_values(array_filter($records, fn (array $record) => $record['category'] === 'academic_programs'));
        $this->assertCount(15, $programs);

        $service = new CampusKnowledgeService();
        foreach ($programs as $record) {
            $this->assertMatchesRegularExpression('/lists? (.+?) as offered/u', $record['answer']);
            preg_match('/lists? (.+?) as offered/u', $record['answer'], $match);
            $programName = $match[1];
            $result = $service->search("Does NEMSU Tandag offer {$programName}?");

            $this->assertNotNull($result, $record['topic']);
            $this->assertSame($record['topic'], $result['record']['topic']);
            $this->assertSame($record['answer'], $result['record']['answer']);
            $this->assertSame($record['source_url'], $result['record']['source_url']);
        }
    }

    public function test_english_filipino_and_bisaya_questions_match_the_computer_science_record(): void
    {
        $service = new CampusKnowledgeService();
        $questions = [
            'Does NEMSU Tandag offer Bachelor of Science in Computer Science?',
            'May Bachelor of Science in Computer Science ba sa NEMSU Tandag?',
            'Naa ba ang Bachelor of Science in Computer Science sa NEMSU Tandag?',
        ];

        foreach ($questions as $question) {
            $this->assertSame(
                'BS Computer Science / BSCS availability at Tandag',
                $service->search($question)['record']['topic'] ?? null,
                $question
            );
        }
    }

    public function test_history_mission_vision_and_facility_records_are_retrievable(): void
    {
        $service = new CampusKnowledgeService();
        $cases = [
            ['When did NEMSU begin in Tandag?', 'NEMSU early history in Tandag'],
            ['What is the mission of NEMSU?', 'NEMSU mission'],
            ['What is the vision of NEMSU?', 'NEMSU vision'],
            ['Where is the University Board Room at Tandag?', 'Tandag Administration Building and University Board Room'],
            ['What is NEMSU?', 'NEMSU official identity'],
        ];

        foreach ($cases as [$question, $topic]) {
            $this->assertSame($topic, $service->search($question)['record']['topic'] ?? null, $question);
        }
    }

    public function test_mission_and_vision_match_filipino_and_bisaya_terms(): void
    {
        $service = new CampusKnowledgeService();
        foreach ([
            ['Ano ang misyon ng NEMSU?', 'NEMSU mission'],
            ['Unsa ang misyon sa NEMSU?', 'NEMSU mission'],
            ['Ano ang bisyon ng NEMSU?', 'NEMSU vision'],
            ['Unsa ang bisyon sa NEMSU?', 'NEMSU vision'],
        ] as [$question, $topic]) {
            $this->assertSame($topic, $service->search($question)['record']['topic'] ?? null, $question);
        }
    }

    public function test_board_room_and_building_retrieve_for_natural_location_questions(): void
    {
        $service = new CampusKnowledgeService();
        foreach ([
            'Where is the Board Room located?',
            'Where can I find the University Board Room?',
            'Asa dapit ang University Board Room?',
            'Where is the Administration Building?',
        ] as $question) {
            $this->assertSame(
                'Tandag Administration Building and University Board Room',
                $service->search($question)['record']['topic'] ?? null,
                $question
            );
        }
    }

    public function test_unmatched_and_generic_only_queries_return_no_record(): void
    {
        $service = new CampusKnowledgeService();
        foreach (['campus', 'program', 'school', 'NEMSU', 'Tandag', 'What is the shuttle schedule at Tandag?'] as $question) {
            $this->assertNull($service->search($question), $question);
        }
    }

    public function test_questions_naming_multiple_programs_return_no_single_match(): void
    {
        $service = new CampusKnowledgeService();
        $questions = [
            'Is Biology or Computer Science offered at Tandag?',
            'Compare BS Biology and BS Psychology.',
            'May BS Computer Science at BS Mathematics ba sa Tandag?',
        ];

        foreach ($questions as $question) {
            $this->assertTrue($service->isMultipleProgramQuestion($question), $question);
            $this->assertNull($service->search($question), $question);
        }
    }

    public function test_institutional_address_and_english_filipino_bisaya_location_wording_match_profile(): void
    {
        $service = new CampusKnowledgeService();
        foreach ([
            ["What is NEMSU's address?", 'NEMSU official identity'],
            ['Asa dapit ang NEMSU Main Campus?', 'NEMSU Main Campus (Tandag)'],
            ['Saan matatagpuan ang NEMSU Tandag?', 'NEMSU official identity'],
        ] as [$question, $topic]) {
            $this->assertSame($topic, $service->search($question)['record']['topic'] ?? null, $question);
        }
    }

    public function test_malformed_and_invalid_records_are_skipped_while_valid_record_remains_searchable(): void
    {
        $valid = [
            'topic' => 'Sample NEMSU mission',
            'keywords' => ['What is the sample NEMSU mission?'],
            'answer' => 'Sample verified answer.',
            'category' => 'mission_vision',
            'source_url' => 'https://nemsu.edu.ph/about',
            'verified_at' => '2026-12-02',
            'verification_status' => 'verified_official_source',
        ];
        $invalid = $valid;
        unset($invalid['answer']);
        $path = tempnam(sys_get_temp_dir(), 'campus-knowledge-');
        $this->assertNotFalse($path);

        try {
            file_put_contents($path, "not json\n".json_encode($invalid, JSON_THROW_ON_ERROR)."\n".json_encode($valid, JSON_THROW_ON_ERROR)."\n");
            $result = (new CampusKnowledgeService($path))->search('What is the sample NEMSU mission?');
            $this->assertSame('Sample verified answer.', $result['record']['answer'] ?? null);
        } finally {
            @unlink($path);
        }
    }

    public function test_records_missing_required_values_or_valid_https_sources_are_rejected(): void
    {
        $record = [
            'topic' => 'Sample mission',
            'keywords' => ['What is the sample mission?'],
            'answer' => 'Sample answer.',
            'category' => 'mission_vision',
            'source_url' => 'http://nemsu.edu.ph/about',
            'verified_at' => '2026-12-02',
            'verification_status' => 'verified_official_source',
        ];
        $path = tempnam(sys_get_temp_dir(), 'campus-knowledge-');
        $this->assertNotFalse($path);

        try {
            file_put_contents($path, json_encode($record, JSON_THROW_ON_ERROR));
            $this->assertNull((new CampusKnowledgeService($path))->search('What is the sample mission?'));
        } finally {
            @unlink($path);
        }
    }

    private function dataset(): array
    {
        return array_map(
            fn (string $line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            file(resource_path('data/campus_knowledge_proposed.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []
        );
    }
}
