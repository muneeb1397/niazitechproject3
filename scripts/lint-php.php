<?php
// Syntax-checks every .php file under /repo (mounted by lint-php.sh) using the
// PHP parser inside WordPress Playground (token_get_all with TOKEN_PARSE).
$bad = 0; $n = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/repo/wp-content', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
	if (substr($f->getPathname(), -4) !== '.php') { continue; }
	$n++;
	try { token_get_all(file_get_contents($f->getPathname()), TOKEN_PARSE); }
	catch (ParseError $e) { echo 'FAIL ' . $f->getPathname() . ':' . $e->getLine() . ' ' . $e->getMessage() . "\n"; $bad++; }
}
echo "Checked $n PHP files, $bad failed\n";
exit($bad ? 1 : 0);
