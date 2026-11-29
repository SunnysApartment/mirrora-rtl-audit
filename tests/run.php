<?php
/**
 * Standalone tests for RTLD_Rules. Run: php tests/run.php
 *
 * @package Mirrora_RTL_Audit
 */

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-rtld-rules.php';

$failures = 0;

/**
 * Assert helper.
 *
 * @param bool   $cond Condition.
 * @param string $msg  Message.
 */
function rtld_assert( $cond, $msg ) {
	global $failures;
	echo ( $cond ? "  ok   " : "  FAIL " ) . $msg . "\n";
	if ( ! $cond ) {
		++$failures;
	}
}

$css      = file_get_contents( __DIR__ . '/fixtures/sample.css' );
$findings = RTLD_Rules::analyze( $css );

$got = array();
foreach ( $findings as $f ) {
	$got[] = $f['line'] . ':' . $f['rule'];
}

$expected = array(
	'1:spacing',
	'3:float',
	'4:text-align',
	'8:shorthand',
	'10:radius-shorthand',
	'12:position-keyword',
	'13:gradient',
	'15:offset',
	'17:border',
	'20:direction',
	'24:position-keyword',
	'25:radius',
	'26:scroll',
	'27:clear',
	'32:offset',
	'33:gradient',
	'34:float',
	'36:position-keyword',
	'37:position-keyword',
	'38:spacing',
	'39:direction',
	'40:offset',
	'41:offset',
	'41:offset',
	'42:position-keyword',
	'43:spacing',
	'43:position-keyword',
	'44:spacing',
);

echo "Findings: " . implode( ', ', $got ) . "\n";
rtld_assert( $got === $expected, 'fixture produces exactly the expected findings' );

$by_line = array();
foreach ( $findings as $f ) {
	$by_line[ $f['line'] ] = $f;
}
rtld_assert( 'text-align: end !important;' === $by_line[4]['suggestion'], 'text-align keeps !important' );
rtld_assert( 'padding-block: 0; padding-inline: 20px 10px;' === $by_line[8]['suggestion'], 'asymmetric padding maps left/right to start/end' );
rtld_assert( 'margin-inline-start: 10px;' === $by_line[1]['suggestion'], 'margin-left maps to margin-inline-start' );
rtld_assert( 0 === strpos( $by_line[13]['suggestion'], '[dir="rtl"] .m { background-image: linear-gradient(to left' ), 'gradient flipped in override' );
rtld_assert( false !== strpos( $by_line[24]['suggestion'], 'right top' ) && false !== strpos( $by_line[24]['suggestion'], 'base64' ), 'data URI kept, keyword flipped' );
rtld_assert( 'high' === $by_line[15]['severity'], 'right: 0 is high severity' );
rtld_assert( 'border-start-start-radius: 4px;' === $by_line[25]['suggestion'], 'corner radius maps to logical corner' );
rtld_assert( 'clear: inline-end;' === $by_line[27]['suggestion'], 'clear maps to inline-end' );
rtld_assert( 'inset-inline-start: calc(100% - var(--x)) !important;' === $by_line[32]['suggestion'], 'nested parentheses kept whole' );
rtld_assert( false !== strpos( $by_line[36]['suggestion'], '"arrow-left.png" 1x) left top' ), 'file name in string kept, keyword flipped' );
rtld_assert( 0 === strpos( $by_line[37]['suggestion'], '[dir="rtl"] .ag, [dir="rtl"] .ah:is(.x, .y) {' ), 'override prefixes every selector in a list' );
rtld_assert( 'background-position: right top;' === $by_line[42]['suggestion'], 'keyframes suggestion is the bare flipped declaration' );
$mb = RTLD_Rules::analyze( '.é{margin-left:1px}' );
rtld_assert( 4 === $mb[0]['col'], 'col counts characters, not bytes' );

// Minified input: same results on one line.
$min = preg_replace( '/\s*\n\s*/', '', preg_replace( '#/\*.*?\*/#s', '', $css ) );
rtld_assert( count( RTLD_Rules::analyze( $min ) ) === count( $expected ), 'minified CSS yields the same count' );

// Robustness.
rtld_assert( array() === RTLD_Rules::analyze( '' ), 'empty input' );
rtld_assert( is_array( RTLD_Rules::analyze( '.x { margin-left: 1px; ' ) ), 'unclosed block does not crash' );
rtld_assert( is_array( RTLD_Rules::analyze( '/* unclosed comment .x { left: 0 }' ) ), 'unclosed comment does not crash' );
rtld_assert( 1 === count( RTLD_Rules::analyze( '.x { margin-left: 1px; ' ) ), 'unclosed block at end of file is still analyzed' );
rtld_assert( 2 === count( RTLD_Rules::analyze( '.a{content:"/*"} .b{margin-left:1px} /* x */ .c{left:0}' ) ), 'comment opener inside a string is ignored' );
rtld_assert( 1 === count( RTLD_Rules::analyze( '/*' . str_repeat( 'a', 1100000 ) . '*/ .a{left:0}' ) ), 'comment over 1 MB does not blank the file' );
rtld_assert( 1 === count( RTLD_Rules::analyze( '.a{left:50%;transform:translateX(50%)}' ) ), 'left:50% + translateX(50%) is not centering' );
rtld_assert( array() === RTLD_Rules::analyze( '.a{right:50%;transform:translateX(50%)}' ), 'right:50% + translateX(50%) is centering' );

// Performance: ~1.5 MB stylesheet.
$big   = str_repeat( ".x{margin-left:4px;color:red}\n.y{padding:1px 2px 3px 4px}\n", 25000 );
$start = microtime( true );
$res   = RTLD_Rules::analyze( $big );
$secs  = microtime( true ) - $start;
rtld_assert( $secs < 3, sprintf( '1.5 MB parsed in %.2fs', $secs ) );
rtld_assert( RTLD_Rules::MAX_PER_FILE === count( $res ), 'per-file cap applied' );

echo $failures ? "\n{$failures} failure(s)\n" : "\nAll tests passed\n";
exit( $failures ? 1 : 0 );
