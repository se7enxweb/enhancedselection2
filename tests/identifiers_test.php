<?php
/**
 * Tests SckEnhancedSelectionIdentifiers without the kernel.
 *
 * Run: php tests/identifiers_test.php (exit code 0 when every check passes)
 */

require_once __DIR__ . '/../classes/sckenhancedselectionidentifiers.php';

class SckEnhancedSelectionTestGadget
{
    public static $woken = 0;
    public static $destroyed = 0;
    public $payload = 'x';

    public function __wakeup()
    {
        self::$woken++;
    }

    public function __destruct()
    {
        self::$destroyed++;
    }
}

$failures = 0;
$checks = 0;

function check( $label, $expected, $actual )
{
    global $failures, $checks;
    $checks++;
    if ( $expected === $actual )
    {
        echo "PASS: $label\n";
        return;
    }
    $failures++;
    echo "FAIL: $label\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n";
}

// The formats the datatypes package sends
check( 'single identifier as-is', array( 'red' ), SckEnhancedSelectionIdentifiers::fromString( 'red' ) );
check( 'serialized list of strings', array( 'red', 'blue' ), SckEnhancedSelectionIdentifiers::fromString( serialize( array( 'red', 'blue' ) ) ) );
check( 'empty string is no selection', array(), SckEnhancedSelectionIdentifiers::fromString( '' ) );
check( 'serialized empty list', array(), SckEnhancedSelectionIdentifiers::fromString( 'a:0:{}' ) );
check( 'identifier with a colon that is not serialized data', array( 'a:b' ), SckEnhancedSelectionIdentifiers::fromString( 'a:b' ) );
check( 'serialized list with integer identifiers', array( '1', '2' ), SckEnhancedSelectionIdentifiers::fromString( serialize( array( 1, 2 ) ) ) );
check( 'serialized single string', array( 'green' ), SckEnhancedSelectionIdentifiers::fromString( serialize( 'green' ) ) );

// Round trips through toString()
foreach ( array( array( 'red' ), array( 'red', 'blue', 'green' ), array() ) as $list )
{
    $string = SckEnhancedSelectionIdentifiers::toString( $list );
    check( 'round trip of ' . json_encode( $list ), $list, SckEnhancedSelectionIdentifiers::fromString( $string ) );
}
check( 'toString of one identifier is the identifier', 'red', SckEnhancedSelectionIdentifiers::toString( array( 'red' ) ) );
check( 'toString of several is a serialized list', serialize( array( 'red', 'blue' ) ), SckEnhancedSelectionIdentifiers::toString( array( 'red', 'blue' ) ) );

// Object payloads are refused and never instantiated
$object = serialize( new SckEnhancedSelectionTestGadget() );
SckEnhancedSelectionTestGadget::$woken = 0;
SckEnhancedSelectionTestGadget::$destroyed = 0;
check( 'serialized object is refused', array(), SckEnhancedSelectionIdentifiers::fromString( $object ) );
check( 'serialized object in a list is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'a:2:{i:0;s:3:"red";i:1;' . $object . '}' ) );
check( 'stdClass is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'O:8:"stdClass":1:{s:1:"a";s:1:"b";}' ) );
check( 'custom serialized object is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'C:11:"ArrayObject":21:{x:i:0;a:0:{};m:a:0:{}}' ) );
gc_collect_cycles();
check( 'no object was woken up', 0, SckEnhancedSelectionTestGadget::$woken );
check( 'no object was destroyed', 0, SckEnhancedSelectionTestGadget::$destroyed );

// Other shapes that are not identifiers
check( 'nested list is refused', array(), SckEnhancedSelectionIdentifiers::fromString( serialize( array( 'red', array( 'blue' ) ) ) ) );
check( 'serialized boolean is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'b:1;' ) );
check( 'serialized false is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'b:0;' ) );
check( 'serialized null is refused', array(), SckEnhancedSelectionIdentifiers::fromString( 'N;' ) );
check( 'broken serialized data reads as text, without a warning', array( 'a:1:{i:0;s:9:"x";}' ), SckEnhancedSelectionIdentifiers::fromString( 'a:1:{i:0;s:9:"x";}' ) );
check( 'non-string input to fromString', array(), SckEnhancedSelectionIdentifiers::fromString( new stdClass() ) );

// Posted form values
check( 'posted list', array( 'red', 'blue' ), SckEnhancedSelectionIdentifiers::normalize( array( 'red', 'blue' ) ) );
check( 'posted single value', array( 'red' ), SckEnhancedSelectionIdentifiers::normalize( 'red' ) );
check( 'posted list with an array inside is refused', array(), SckEnhancedSelectionIdentifiers::normalize( array( 'red', array( 'x' ) ) ) );
check( 'posted null', array(), SckEnhancedSelectionIdentifiers::normalize( null ) );

// Package element of an object attribute
$dom = new DOMDocument( '1.0', 'utf-8' );
$element = $dom->appendChild( $dom->createElement( 'attribute' ) );
check( 'an element without identifiers says nothing about the selection', null, SckEnhancedSelectionIdentifiers::fromDOM( $element ) );
SckEnhancedSelectionIdentifiers::toDOM( $element, array( 'red', 'a & <b>' ) );
$copy = new DOMDocument();
$copy->loadXML( $dom->saveXML() );
check( 'identifiers survive the package element', array( 'red', 'a & <b>' ), SckEnhancedSelectionIdentifiers::fromDOM( $copy->documentElement ) );
$empty = $dom->createElement( 'attribute' );
SckEnhancedSelectionIdentifiers::toDOM( $empty, array() );
check( 'an empty selection stays empty', array(), SckEnhancedSelectionIdentifiers::fromDOM( $empty ) );

echo "\n$checks checks, $failures failed\n";
exit( $failures === 0 ? 0 : 1 );
