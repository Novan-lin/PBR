<?php

// Ensure writable compiled views directory exists on Vercel's read-only filesystem.
if (! is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0755, true);
}

require __DIR__.'/../public/index.php';
