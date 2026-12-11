<?php

namespace App\Filesystem;

use Aws\S3\S3ClientInterface;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use League\Flysystem\AwsS3V3\VisibilityConverter;
use League\Flysystem\FileAttributes;
use League\MimeTypeDetection\MimeTypeDetector;
use RuntimeException;

class SupabaseS3Adapter extends AwsS3V3Adapter
{
    public function __construct(
        S3ClientInterface $client,
        string $bucket,
        private readonly string $bucketVisibility,
        string $prefix = '',
        ?VisibilityConverter $visibility = null,
        ?MimeTypeDetector $mimeTypeDetector = null,
        array $options = [],
        bool $streamReads = true,
    ) {
        if (! in_array($bucketVisibility, ['public', 'private'], true)) {
            throw new RuntimeException(
                'Supabase bucket visibility must be public or private.'
            );
        }

        parent::__construct(
            $client,
            $bucket,
            $prefix,
            $visibility,
            $mimeTypeDetector,
            $options,
            $streamReads,
        );
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes(
            $path,
            null,
            $this->bucketVisibility,
        );
    }

    public function setVisibility(string $path, string $visibility): void
    {
        if ($visibility !== $this->bucketVisibility) {
            throw new RuntimeException(
                'Cannot change object visibility: Supabase bucket visibility is fixed.'
            );
        }
    }
}