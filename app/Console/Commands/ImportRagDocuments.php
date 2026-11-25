<?php

namespace App\Console\Commands;

use App\Services\EmbeddingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportRagDocuments extends Command
{
    protected $signature = 'rag:import';

    protected $description = 'Import NEMChow AI knowledge documents';

    public function handle(EmbeddingService $embeddingService): int
    {
        $filePath = resource_path('data/nemchow_knowledge.jsonl');

        if (!File::exists($filePath)) {
            $this->error("Dataset file not found: {$filePath}");

            return self::FAILURE;
        }

        if (!Schema::hasTable('rag_documents')) {
            $this->error('rag_documents table not found. Run the database migrations first.');

            return self::FAILURE;
        }

        $this->info('Starting NEMChow AI knowledge import...');

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';

        $imported = 0;
        $failed = 0;

        foreach ($lines as $index => $line) {
            try {
                $document = json_decode($line, true);

                if (!is_array($document)) {
                    throw new \RuntimeException('Invalid JSON on line ' . ($index + 1));
                }

                $question = trim((string) ($document['question'] ?? ''));
                $body = trim((string) ($document['content'] ?? ''));
                $content = trim($question . "\n" . $body);

                if ($content === '') {
                    throw new \RuntimeException('Document has no question or content.');
                }

                $documentId = trim((string) ($document['id'] ?? ''));
                $existingId = $documentId !== ''
                    ? DB::table('rag_documents')->where('document_id', $documentId)->value('id')
                    : null;
                $record = [
                    'document_id' => $documentId !== '' ? $documentId : null,
                    'type' => $document['type'] ?? 'faq',
                    'question' => $question !== '' ? $question : null,
                    'content' => $body !== '' ? $body : $content,
                    'source' => $document['source'] ?? basename($filePath),
                    'updated_at' => now(),
                ];

                if ($isPostgres) {
                    $embeddingString = '[' . implode(',', $embeddingService->embed($content)) . ']';

                    if ($existingId) {
                        DB::statement(
                            'UPDATE rag_documents
                            SET document_id = ?, type = ?, question = ?, content = ?, source = ?,
                                embedding = ?::vector, updated_at = NOW()
                            WHERE id = ?',
                            [
                                $record['document_id'],
                                $record['type'],
                                $record['question'],
                                $record['content'],
                                $record['source'],
                                $embeddingString,
                                $existingId,
                            ]
                        );
                    } else {
                        DB::statement(
                            'INSERT INTO rag_documents
                            (document_id, type, question, content, source, embedding, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, ?::vector, NOW(), NOW())',
                            [
                                $record['document_id'],
                                $record['type'],
                                $record['question'],
                                $record['content'],
                                $record['source'],
                                $embeddingString,
                            ]
                        );
                    }
                } elseif ($existingId) {
                    DB::table('rag_documents')->where('id', $existingId)->update($record);
                } else {
                    $record['created_at'] = now();
                    DB::table('rag_documents')->insert($record);
                }

                $imported++;

                $this->info('Imported or updated: ' . ($document['id'] ?? 'Document ' . ($index + 1)));
            } catch (Throwable $e) {
                $failed++;

                $this->error('Failed on line ' . ($index + 1) . ': ' . $e->getMessage());

                Log::error('RAG document import failed', [
                    'line' => $index + 1,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->newLine();
        $this->info("Import completed. Imported or updated: {$imported}; Failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}