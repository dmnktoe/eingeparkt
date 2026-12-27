<?php

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/class-fahrzeugsync-creole.php';

fahrzeugsync_section( 'A real vehicle description from the feed' );

$real = '**The following modifications were made: 108 kW with intercooler, suspension, wheels and tyres, sports steering wheel, Recaro seats, LED headlights, navigation, sound system, camera, auxiliary heating, boot conversion with commercial registration etc.\\\\\\\\Further equipment:**\\\\Driver/passenger airbag, brake assist, body: 3-door, tinted glazing';

$html = Fahrzeugsync_Creole::to_html( $real );

fahrzeugsync_assert( 'no backslash survives', false, strpos( $html, '\\' ) );
fahrzeugsync_assert_contains( 'bold opened', '<strong>', $html );
fahrzeugsync_assert_contains( 'bold closed', '</strong>', $html );
fahrzeugsync_assert_contains( 'text at the start', 'The following modifications were made', $html );
fahrzeugsync_assert_contains( 'text at the end', 'tinted glazing', $html );
fahrzeugsync_assert( 'two paragraphs', 2, substr_count( $html, '<p>' ) );
fahrzeugsync_assert( 'one break in the second paragraph', 1, substr_count( $html, '<br>' ) );

fahrzeugsync_section( 'Line break: two backslashes' );

fahrzeugsync_assert( 'one break', '<p>A<br>B</p>', Fahrzeugsync_Creole::to_html( 'A\\\\B' ) );
fahrzeugsync_assert( 'two breaks = paragraph', '<p>A</p><p>B</p>', Fahrzeugsync_Creole::to_html( 'A\\\\\\\\B' ) );

fahrzeugsync_section( 'Bold' );

fahrzeugsync_assert( 'plain', '<p><strong>fett</strong></p>', Fahrzeugsync_Creole::to_html( '**fett**' ) );
fahrzeugsync_assert(
	'spanning a line break',
	'<p><strong>eins<br>zwei</strong></p>',
	Fahrzeugsync_Creole::to_html( '**eins\\\\zwei**' )
);
fahrzeugsync_assert( 'an unpaired marker is left alone', '<p>**halb</p>', Fahrzeugsync_Creole::to_html( '**halb' ) );

fahrzeugsync_section( 'Horizontal rule' );

fahrzeugsync_assert( 'on its own', '<hr>', Fahrzeugsync_Creole::to_html( '----' ) );
fahrzeugsync_assert( 'between text', '<p>A</p><hr><p>B</p>', Fahrzeugsync_Creole::to_html( 'A\\\\----\\\\B' ) );

fahrzeugsync_section( 'Bullet list' );

fahrzeugsync_assert(
	'two entries',
	'<ul><li>eins</li><li>zwei</li></ul>',
	Fahrzeugsync_Creole::to_html( '* eins\\\\* zwei\\\\' )
);
fahrzeugsync_assert(
	'paragraph before the list',
	'<p>Ausstattung:</p><ul><li>Navi</li></ul>',
	Fahrzeugsync_Creole::to_html( 'Ausstattung:\\\\* Navi\\\\' )
);
fahrzeugsync_assert( 'asterisk without a space', '<p>*not a bullet</p>', Fahrzeugsync_Creole::to_html( '*not a bullet' ) );

fahrzeugsync_section( 'HTML entities from the feed' );

fahrzeugsync_assert(
	'manufacturerColorName',
	'BLACK SOLID "STONE" / Solid',
	Fahrzeugsync_Creole::decode_field( 'BLACK SOLID &quot;STONE&quot; / Solid' )
);
fahrzeugsync_assert_contains(
	'entity in the description is escaped correctly',
	'&quot;STONE&quot;',
	Fahrzeugsync_Creole::to_html( 'Farbe &quot;STONE&quot;' )
);

fahrzeugsync_section( 'HTML from the feed is displayed, not executed' );

$evil = Fahrzeugsync_Creole::to_html( '<script>alert(1)</script>' );
fahrzeugsync_assert( 'no open script tag', false, strpos( $evil, '<script>' ) );
fahrzeugsync_assert_contains( 'shown escaped', '&lt;script&gt;', $evil );

$onclick = Fahrzeugsync_Creole::to_html( '<a href="#" onclick="boom()">Klick</a>' );
fahrzeugsync_assert( 'no anchor tag', false, strpos( $onclick, '<a href' ) );

fahrzeugsync_section( 'Empty input' );

fahrzeugsync_assert( 'empty string', '', Fahrzeugsync_Creole::to_html( '' ) );
fahrzeugsync_assert( 'whitespace only', '', Fahrzeugsync_Creole::to_html( "  \n  " ) );
fahrzeugsync_assert( 'null', '', Fahrzeugsync_Creole::to_html( null ) );

fahrzeugsync_result();
