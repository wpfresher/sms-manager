<?php
/**
 * Release version helper for GitHub Actions (CLI only, never shipped).
 *
 * Works for every BeautifulPlugins plugin, free or Pro: the slug comes from package.json "name"
 * and the main file is {slug}.php.
 *
 * Usage:
 *   php .github/scripts/bump-version.php                       Bump patch (x.y.9 rolls over to x.(y+1).0).
 *   php .github/scripts/bump-version.php --version=1.2.0       Set an explicit version.
 *   php .github/scripts/bump-version.php --changelog=FILE      Also add a readme.txt changelog entry
 *                                                              (one line per change, a generic line when
 *                                                              FILE is empty) unless one already exists.
 *   php .github/scripts/bump-version.php --check=1.2.0         Exit 1 unless every version reference
 *                                                              equals 1.2.0 and readme.txt (when there is
 *                                                              one) has a changelog entry for it.
 *
 * Version references kept in sync:
 * - {slug}.php: "Version:" header and the version passed to Plugin::create() / PremiumPlugin::create().
 * - readme.txt: "Stable tag:" (free plugins; skipped when there is no readme.txt).
 * - package.json: "version".
 *
 * @package BeautifulPlugins
 */

// phpcs:disable -- CLI build script, not part of the plugin.

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

chdir( dirname( __DIR__, 2 ) );

const BP_RELEASE_README_FILE  = 'readme.txt';
const BP_RELEASE_PACKAGE_FILE = 'package.json';

function bp_release_fail( string $message ): void {
	fwrite( STDERR, "::error::{$message}\n" );
	exit( 1 );
}

function bp_release_read( string $file ): string {
	$content = file_get_contents( $file );
	if ( false === $content ) {
		bp_release_fail( "Unable to read {$file}" );
	}
	return $content;
}

function bp_release_plugin_file(): string {
	$package = json_decode( bp_release_read( BP_RELEASE_PACKAGE_FILE ), true );
	$slug    = is_array( $package ) && isset( $package['name'] ) ? (string) $package['name'] : '';
	if ( '' === $slug || ! is_readable( "{$slug}.php" ) ) {
		bp_release_fail( 'package.json "name" must be the plugin slug, with {slug}.php next to it' );
	}
	return "{$slug}.php";
}

/**
 * Every version reference: label => [file, regex with the version in group 2].
 */
function bp_release_patterns(): array {
	$plugin   = bp_release_plugin_file();
	$patterns = array(
		'plugin header'        => array( $plugin, '/^(\s*\*\s*Version:\s*)(\d+\.\d+\.\d+)/m' ),
		'::create() version'   => array( $plugin, "/(::create\s*\(\s*__FILE__\s*,\s*['\"])(\d+\.\d+\.\d+)(['\"]\s*\))/" ),
		'package.json version' => array( BP_RELEASE_PACKAGE_FILE, '/^(\s*"version":\s*")(\d+\.\d+\.\d+)(")/m' ),
	);
	if ( is_readable( BP_RELEASE_README_FILE ) ) {
		$patterns['readme Stable tag'] = array( BP_RELEASE_README_FILE, '/^(Stable tag:\s*)(\d+\.\d+\.\d+)/m' );
	}
	return $patterns;
}

function bp_release_has_changelog( string $readme, string $version ): bool {
	return 1 === preg_match( '/^= ' . preg_quote( $version, '/' ) . ' =\s*$/m', $readme );
}

$options = getopt( '', array( 'version:', 'changelog:', 'check:' ) );

// --check: verify, change nothing.
if ( isset( $options['check'] ) ) {
	$expected = (string) $options['check'];
	$errors   = array();
	foreach ( bp_release_patterns() as $label => list( $file, $pattern ) ) {
		if ( ! preg_match( $pattern, bp_release_read( $file ), $m ) ) {
			$errors[] = "{$label} not found in {$file}";
		} elseif ( $m[2] !== $expected ) {
			$errors[] = "{$label} in {$file} is {$m[2]}, expected {$expected}";
		} else {
			echo "✓ {$label}: {$m[2]}\n";
		}
	}
	if ( is_readable( BP_RELEASE_README_FILE ) ) {
		if ( ! bp_release_has_changelog( bp_release_read( BP_RELEASE_README_FILE ), $expected ) ) {
			$errors[] = "readme.txt has no changelog entry \"= {$expected} =\"";
		} else {
			echo "✓ readme changelog entry: {$expected}\n";
		}
	}
	foreach ( $errors as $error ) {
		fwrite( STDERR, "::error::{$error}\n" );
	}
	exit( $errors ? 1 : 0 );
}

// Current version comes from the plugin header.
$patterns = bp_release_patterns();
if ( ! preg_match( $patterns['plugin header'][1], bp_release_read( $patterns['plugin header'][0] ), $m ) ) {
	bp_release_fail( 'Unable to find the Version header in ' . $patterns['plugin header'][0] );
}
$current = $m[2];

if ( isset( $options['version'] ) ) {
	$new = (string) $options['version'];
	if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $new ) ) {
		bp_release_fail( "Invalid version \"{$new}\", expected x.y.z" );
	}
	if ( version_compare( $new, $current, '<=' ) ) {
		bp_release_fail( "New version {$new} must be greater than the current {$current}" );
	}
} else {
	list( $major, $minor, $patch ) = array_map( 'intval', explode( '.', $current ) );
	if ( $patch >= 9 ) {
		$patch = 0;
		++$minor;
	} else {
		++$patch;
	}
	$new = "{$major}.{$minor}.{$patch}";
}

echo "Current version: {$current}\nNew version:     {$new}\n";

// Replace every reference; each must match exactly once so nothing is silently skipped.
$contents = array();
foreach ( $patterns as $label => list( $file, $pattern ) ) {
	$contents[ $file ] = $contents[ $file ] ?? bp_release_read( $file );
	$contents[ $file ] = preg_replace_callback(
		$pattern,
		static function ( array $m ) use ( $new ): string {
			return $m[1] . $new . ( $m[3] ?? '' );
		},
		$contents[ $file ],
		-1,
		$count
	);
	if ( 1 !== $count ) {
		bp_release_fail( "Expected exactly one {$label} in {$file}, found {$count}" );
	}
	echo "✓ {$label}\n";
}

// Optional changelog entry.
if ( isset( $options['changelog'] ) && isset( $contents[ BP_RELEASE_README_FILE ] ) ) {
	$readme = $contents[ BP_RELEASE_README_FILE ];
	if ( bp_release_has_changelog( $readme, $new ) ) {
		echo "ℹ readme.txt already has a changelog entry for {$new}, keeping it\n";
	} else {
		$lines = array_filter( array_map( 'trim', file( (string) $options['changelog'] ) ?: array() ) );
		if ( ! $lines ) {
			$lines = array( 'Maintenance and compatibility improvements.' );
		}
		$entry  = "= {$new} =\n" . implode( "\n", array_map( static fn( $l ) => '* ' . ltrim( $l, '*- ' ), $lines ) ) . "\n\n";
		$readme = preg_replace( '/^(== Changelog ==\s*\n\s*\n?)/m', '${1}' . addcslashes( $entry, '\\$' ), $readme, 1, $count );
		if ( 1 !== $count ) {
			bp_release_fail( 'Unable to find "== Changelog ==" in readme.txt' );
		}
		$contents[ BP_RELEASE_README_FILE ] = $readme;
		echo "✓ readme changelog entry added\n";
	}
}

foreach ( $contents as $file => $content ) {
	file_put_contents( $file, $content );
}

$output_file = getenv( 'GITHUB_OUTPUT' );
if ( $output_file ) {
	file_put_contents( $output_file, "version={$new}\nprevious={$current}\n", FILE_APPEND );
}

echo "\n✅ Version bumped from {$current} to {$new}\n";
